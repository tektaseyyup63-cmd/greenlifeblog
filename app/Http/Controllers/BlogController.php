<?php

namespace App\Http\Controllers;

use App\Models\ArticleSeries;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PushSubscription;
use App\Models\ReadingEvent;
use App\Models\User;
use App\Notifications\MentionedInComment;
use App\Services\AuditLogger;
use App\Services\CommentModerationService;
use App\Services\GamificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class BlogController extends Controller
{
    public function index(): View
    {
        $published = Post::query()->published();
        $trending = (clone $published)->with(['author', 'category'])->where('published_at', '>=', now()->subDays(7))->latest('views')->take(4)->get();
        $recommendations = $trending->isNotEmpty()
            ? $trending
            : (clone $published)->with(['author', 'category'])->latest('published_at')->take(4)->get();
        $tagCloud = (clone $published)->get(['tags'])->flatMap(fn (Post $post) => $post->tags ?? [])
            ->filter()->countBy()->sortDesc()->take(18)
            ->map(fn (int $count, string $tag) => ['label' => $tag, 'slug' => Str::slug($tag), 'count' => $count])->values();
        $archiveMonths = $this->archiveMonths();

        return view('blog.home', [
            'categories' => Category::withCount('posts')->orderBy('name')->get(),
            'series' => ArticleSeries::query()->withCount(['posts' => fn (Builder $query) => $query->published()])
                ->with(['posts' => fn (HasMany $query) => $query->published()->with('category')])
                ->whereHas('posts', fn (Builder $query) => $query->published())
                ->latest()->take(3)->get(),
            'featured' => (clone $published)->with(['author', 'category'])->latest('published_at')->first(),
            'posts' => (clone $published)->with(['author', 'category'])->latest('published_at')->paginate(6),
            'trending' => $trending,
            'recommendations' => $recommendations,
            'tagCloud' => $tagCloud,
            'archiveMonths' => $archiveMonths,
        ]);
    }

    public function category(string $slug): View
    {
        $category = Category::where('slug', $slug)->firstOrFail();
        $posts = Post::query()->published()->with(['author', 'category', 'categories'])
            ->where(fn (Builder $query) => $query->where('category_id', $category->id)
                ->orWhereHas('categories', fn (Builder $categories) => $categories->whereKey($category->id)))
            ->latest('published_at')->paginate(9);

        return view('blog.list', compact('category', 'posts'));
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q'));
        $posts = $this->searchQuery($query)->paginate(9)->withQueryString();

        return view('blog.search', compact('posts', 'query'));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $posts = $this->searchQuery(trim($validated['q']))->take(5)->get();

        return response()->json(['posts' => $posts->map(fn (Post $post) => [
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'category' => $post->category->name,
            'url' => route('post.show', $post),
        ])]);
    }

    public function tag(string $slug): View
    {
        $tag = Post::query()->published()->get(['tags'])->flatMap(fn (Post $post) => $post->tags ?? [])
            ->first(fn (string $label) => Str::slug($label) === $slug);
        abort_if($tag === null, 404);

        $posts = Post::query()->published()->whereJsonContains('tags', $tag)->with(['author', 'category'])->latest('published_at')->paginate(9);

        return view('blog.list', ['category' => null, 'tag' => $tag, 'posts' => $posts]);
    }

    public function archive(Request $request, ?string $year = null, ?string $month = null): View
    {
        $validated = validator(['year' => $year ?? $request->query('year'), 'month' => $month ?? $request->query('month')], [
            'year' => ['nullable', 'integer', 'between:1900,2200'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ])->validate();
        $year = isset($validated['year']) ? (int) $validated['year'] : null;
        $month = isset($validated['month']) ? (int) $validated['month'] : null;
        $query = Post::query()->published()->with(['author', 'category']);
        if ($year) {
            $query->whereYear('published_at', $year);
        }
        if ($month) {
            $query->whereMonth('published_at', $month);
        }
        $posts = $query->latest('published_at')->paginate(12)->withQueryString();

        return view('blog.archive', ['posts' => $posts, 'year' => $year, 'month' => $month, 'archiveMonths' => $this->archiveMonths()]);
    }

    public function morePosts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:home,category,tag,search,archive'],
            'category' => ['nullable', 'string', 'max:160'],
            'q' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1900,2200'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $query = Post::query()->published()->with(['author', 'category']);
        if ($validated['scope'] === 'category') {
            $category = Category::where('slug', $validated['category'] ?? '')->firstOrFail();
            $query->where(fn (Builder $builder) => $builder->where('category_id', $category->id)
                ->orWhereHas('categories', fn (Builder $categories) => $categories->whereKey($category->id)));
        } elseif ($validated['scope'] === 'tag') {
            $tag = Post::query()->published()->get(['tags'])->flatMap(fn (Post $post) => $post->tags ?? [])
                ->first(fn (string $label) => Str::slug($label) === ($validated['category'] ?? ''));
            abort_if($tag === null, 404);
            $query->whereJsonContains('tags', $tag);
        } elseif ($validated['scope'] === 'search') {
            $query = $this->searchQuery(trim($validated['q'] ?? ''));
        } elseif ($validated['scope'] === 'archive') {
            $query->when($validated['year'] ?? null, fn (Builder $builder, int $year) => $builder->whereYear('published_at', $year))
                ->when($validated['month'] ?? null, fn (Builder $builder, int $month) => $builder->whereMonth('published_at', $month));
        }
        $posts = $query->latest('published_at')->paginate(9)->withQueryString();

        return response()->json([
            'html' => view($validated['scope'] === 'home' ? 'blog.partials.home-post-cards' : 'blog.partials.post-cards', compact('posts'))->render(),
            'has_more_pages' => $posts->hasMorePages(),
        ]);
    }

    public function recommendations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'history' => ['nullable', 'array', 'max:20'],
            'history.*' => ['integer', 'distinct'],
        ]);
        $historyIds = array_map('intval', $validated['history'] ?? []);
        $viewedPosts = $historyIds === [] ? collect() : Post::query()->published()->whereIn('id', $historyIds)->get(['id', 'category_id', 'tags']);
        $categoryIds = $viewedPosts->pluck('category_id')->unique()->all();
        $interestTags = $viewedPosts->flatMap(fn (Post $post) => $post->tags ?? [])->unique()->take(8)->values();

        $recommendations = collect();
        if ($viewedPosts->isNotEmpty() && ($categoryIds !== [] || $interestTags->isNotEmpty())) {
            $recommendations = Post::query()->published()->with(['author', 'category'])->whereNotIn('id', $historyIds)
                ->where(fn (Builder $builder) => $builder->whereIn('category_id', $categoryIds)
                    ->when($interestTags->isNotEmpty(), function (Builder $tagQuery) use ($interestTags): void {
                        foreach ($interestTags as $tag) {
                            $tagQuery->orWhereJsonContains('tags', $tag);
                        }
                    }))
                ->latest('published_at')->take(4)->get();
        }

        $fallbackIds = $recommendations->pluck('id')->merge($historyIds)->unique()->all();
        if ($recommendations->count() < 4) {
            $fallback = Post::query()->published()->with(['author', 'category'])->whereNotIn('id', $fallbackIds)
                ->where('published_at', '>=', now()->subDays(7))->latest('views')->take(4 - $recommendations->count())->get();
            $recommendations = $recommendations->concat($fallback);
        }
        if ($recommendations->count() < 4) {
            $fallbackIds = $recommendations->pluck('id')->merge($historyIds)->unique()->all();
            $recommendations = $recommendations->concat(Post::query()->published()->with(['author', 'category'])->whereNotIn('id', $fallbackIds)
                ->latest('published_at')->take(4 - $recommendations->count())->get());
        }

        return response()->json([
            'html' => view('blog.partials.post-cards', ['posts' => $recommendations])->render(),
            'personalized' => $viewedPosts->isNotEmpty() && $recommendations->isNotEmpty(),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->status === 'published' || auth()->user()?->hasRole('admin', 'editor'), 404);
        $post->increment('views');
        ReadingEvent::create(['post_id' => $post->id, 'user_id' => auth()->id(), 'viewed_at' => now()]);
        $post->load(['author.followers', 'author.badges', 'category', 'categories', 'reactions', 'references', 'translations', 'comments.author', 'comments.replies.author', 'comments.reactions', 'poll.votes', 'gallery', 'series.posts']);
        $post->setRelation('comments', $post->comments->where('moderation_status', 'approved')->where('is_hidden', false)->whereNull('parent_id')->values());
        $tagTerms = collect($post->tags ?? [])->take(8);
        $postCategoryIds = $post->categories->pluck('id')->push($post->category_id)->filter()->unique();
        $related = Post::query()->published()->with(['author', 'category', 'categories'])->whereKeyNot($post->id)
            ->where(function (Builder $query) use ($post, $tagTerms): void {
                $categoryIds = $post->categories->pluck('id')->push($post->category_id)->filter()->unique();
                $query->where(fn (Builder $categoryQuery) => $categoryQuery->whereIn('category_id', $categoryIds)
                    ->orWhereHas('categories', fn (Builder $categories) => $categories->whereIn('categories.id', $categoryIds)));
                foreach ($tagTerms as $tag) {
                    $query->orWhereJsonContains('tags', $tag);
                }
            })->latest('published_at')->take(12)->get()
            ->map(function (Post $candidate) use ($postCategoryIds, $post): Post {
                $candidateCategoryIds = $candidate->categories->pluck('id')->push($candidate->category_id)->filter()->unique();
                $candidate->setAttribute('similarity_score', ($candidateCategoryIds->intersect($postCategoryIds)->isNotEmpty() ? 3 : 0) + count(array_intersect($candidate->tags ?? [], $post->tags ?? [])));

                return $candidate;
            })->sortByDesc('similarity_score')->take(4)->values();
        $readingMinutes = $post->estimated_reading_minutes;
        $translation = $post->translations->firstWhere('locale', app()->getLocale());
        $displayTitle = $translation?->title ?? $post->title;
        $displayExcerpt = $translation?->excerpt ?? $post->excerpt;
        $displayBody = $translation?->body ?? $post->body;

        $isFollowing = auth()->check() && auth()->user()->following()->whereKey($post->user_id)->exists();

        return view('blog.show', compact('post', 'related', 'readingMinutes', 'isFollowing', 'displayTitle', 'displayExcerpt', 'displayBody'));
    }

    public function share(Post $post): JsonResponse
    {
        abort_unless($post->status === 'published', 404);
        $post->increment('shares');

        return response()->json(['shares' => $post->shares]);
    }

    public function comment(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->status === 'published', 404);
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1500'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'gif_url' => ['nullable', 'url', 'max:2048', 'regex:/^https:\/\/(?:media|i)\.giphy\.com\//i'],
        ]);
        $parent = isset($validated['parent_id']) ? Comment::query()->whereKey($validated['parent_id'])->where('post_id', $post->id)->whereNull('parent_id')->where('moderation_status', 'approved')->firstOrFail() : null;
        $moderation = app(CommentModerationService::class)->inspect($validated['body']);
        $comment = Comment::create(['post_id' => $post->id, 'parent_id' => $parent?->id, 'user_id' => $request->user()->id, 'body' => $validated['body'], 'gif_url' => $validated['gif_url'] ?? null, 'approved' => $moderation['status'] === 'approved', 'moderation_status' => $moderation['status'], 'moderation_score' => $moderation['score'], 'moderation_reason' => $moderation['reason']]);
        app(AuditLogger::class)->record($request->user()->id, 'comment.created', $comment, null, ['moderation_status' => $moderation['status'], 'moderation_score' => $moderation['score']], $request);
        $mentioned = collect();
        if ($moderation['status'] === 'approved') {
            preg_match_all('/@([\p{L}\p{N}_-]{2,40})/u', $validated['body'], $matches);
            foreach (array_unique($matches[1] ?? []) as $username) {
                $target = User::whereRaw('LOWER(username) = ?', [mb_strtolower($username)])->first();
                if ($target && ! $target->is($request->user()) && ($target->notification_preferences['mentions'] ?? true)) {
                    $target->notify(new MentionedInComment($comment));
                    $mentioned->push($target->id);
                }
            }
        }
        if ($moderation['status'] === 'approved') {
            app(GamificationService::class)->award($request->user(), 'comment:'.$comment->id, 1, 'Yorum yaptı');
        }

        return back()->with('success', $moderation['status'] === 'pending' ? 'Yorumunuz denetim kuyruğuna alındı.' : ($mentioned->isNotEmpty() ? 'Yorumunuz ve bahsetme bildirimi eklendi.' : 'Yorumunuz eklendi.'));
    }

    public function subscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
        ]);
        PushSubscription::updateOrCreate(['endpoint' => $validated['endpoint']], [
            'user_id' => $request->user()->id,
            'public_key' => $validated['keys']['p256dh'],
            'auth_token' => $validated['keys']['auth'],
        ]);

        return response()->json(['message' => 'Bildirim aboneliğiniz kaydedildi.']);
    }

    public function unsubscribePush(Request $request): RedirectResponse
    {
        PushSubscription::query()->where('user_id', $request->user()->id)->delete();

        return back()->with('success', 'Bu hesaba bağlı Web Push abonelikleri kaldırıldı.');
    }

    public function pushKey(): JsonResponse
    {
        return response()->json(['key' => config('services.webpush.public_key')]);
    }

    public static function announce(Post $post): void
    {
        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        if (! $publicKey || ! $privateKey) {
            return;
        }
        $webPush = new WebPush(['VAPID' => ['subject' => config('services.webpush.subject'), 'publicKey' => $publicKey, 'privateKey' => $privateKey]]);
        $payload = json_encode(['title' => 'GreenLife’ta yeni keşif', 'body' => $post->title, 'url' => route('post.show', $post)], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        foreach (PushSubscription::all() as $stored) {
            $webPush->queueNotification(new Subscription($stored->endpoint, $stored->public_key, $stored->auth_token, $stored->content_encoding), $payload);
        }
        foreach ($webPush->flush() as $report) {
            if (! $report->isSuccess()) {
                PushSubscription::where('endpoint', $report->getEndpoint())->delete();
            }
        }
    }

    private function searchQuery(string $query): Builder
    {
        return Post::query()->published()->with(['author', 'category'])
            ->where(fn (Builder $builder) => $builder->where('title', 'like', "%{$query}%")
                ->orWhere('body', 'like', "%{$query}%"))
            ->latest('published_at');
    }

    /** @return array<int, array{year: int, month: int, value: string, label: string}> */
    private function archiveMonths(): array
    {
        $monthNames = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

        return Post::query()->published()->whereNotNull('published_at')->latest('published_at')->pluck('published_at')
            ->map(function (string $publishedAt) use ($monthNames): array {
                $date = Carbon::parse($publishedAt);
                $year = (int) $date->format('Y');
                $month = (int) $date->format('n');

                return ['year' => $year, 'month' => $month, 'value' => $date->format('Y-m'), 'label' => $monthNames[$month].' '.$year];
            })->unique('value')->values()->all();
    }
}
