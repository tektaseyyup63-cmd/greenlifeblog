<?php

namespace App\Http\Controllers;

use App\Models\ArticleSeries;
use App\Models\Category;
use App\Models\Comment;
use App\Models\CommunitySubmission;
use App\Models\MediaAsset;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\User;
use App\Notifications\AuthorPublishedPost;
use App\Services\AuditLogger;
use App\Services\GamificationService;
use App\Services\WebhookDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $posts = Post::with(['author', 'category'])->when(! $user->hasRole('admin', 'editor'), fn ($q) => $q->where('user_id', $user->id))->latest()->paginate(12);

        return view('admin.index', ['posts' => $posts, 'totalPosts' => Post::count(), 'publishedPosts' => Post::where('status', 'published')->count(), 'totalViews' => Post::sum('views'), 'maintenance' => Storage::disk('local')->exists('maintenance.flag'), 'pending' => Post::where('status', 'pending_review')->count(), 'submissions' => CommunitySubmission::with('user')->where('status', 'pending')->latest()->take(10)->get()]);
    }

    public function create(): View
    {
        return view('admin.form', ['post' => new Post, 'categories' => Category::orderBy('name')->get(), 'authors' => User::whereIn('role', ['author', 'editor', 'admin'])->orderBy('name')->get(), 'series' => ArticleSeries::orderBy('title')->get(), 'mediaAssets' => MediaAsset::where('user_id', auth()->id())->latest()->get()]);
    }

    public function store(Request $request, GamificationService $points, AuditLogger $audit, WebhookDispatcher $webhooks): RedirectResponse
    {
        $data = $this->validated($request);
        $categoryIds = collect($data['category_ids'] ?? [])->map(fn ($id): int => (int) $id)->push((int) $data['category_id'])->unique()->all();
        unset($data['category_ids']);
        $user = $request->user();
        $isReviewer = $user->hasRole('admin', 'editor');
        $submit = $request->boolean('submit_for_review');
        $requestedStatus = $data['status'];
        $data['user_id'] = $user->id;
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['status'] = $isReviewer && $requestedStatus === 'published' ? (empty($data['scheduled_for']) ? 'published' : 'scheduled') : ($submit ? 'pending_review' : 'draft');
        $data['submitted_at'] = $submit ? now() : null;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $data['preview_token'] = Str::random(48);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }
        $post = Post::create($data);
        $post->categories()->sync($categoryIds);
        $audit->record($user->id, 'post.created', $post, null, $post->only(['title', 'status', 'category_id']), $request);
        $post->coauthors()->sync($request->input('coauthors', []));
        $this->syncGallery($post, $request);
        $this->savePoll($post, $request);
        $this->saveTranslationsAndReferences($post, $request);
        if ($data['status'] === 'published') {
            $this->announce($post, $points, $webhooks);
        }

        return redirect()->route('admin.posts.edit', $post)->with('success', $data['status'] === 'pending_review' ? 'Yazınız editör incelemesine gönderildi.' : 'Yazı kaydedildi.');
    }

    public function edit(Post $post): View
    {
        $this->authorizePost($post);
        $post->load(['coauthors', 'poll', 'revisions.editor']);

        return view('admin.form', ['post' => $post, 'categories' => Category::orderBy('name')->get(), 'authors' => User::whereIn('role', ['author', 'editor', 'admin'])->orderBy('name')->get(), 'series' => ArticleSeries::orderBy('title')->get(), 'mediaAssets' => MediaAsset::where('user_id', auth()->id())->latest()->get()]);
    }

    public function update(Request $request, Post $post, GamificationService $points, AuditLogger $audit, WebhookDispatcher $webhooks): RedirectResponse
    {
        $this->authorizePost($post);
        $data = $this->validated($request);
        $categoryIds = collect($data['category_ids'] ?? [])->map(fn ($id): int => (int) $id)->push((int) $data['category_id'])->unique()->all();
        unset($data['category_ids']);
        $user = $request->user();
        $isReviewer = $user->hasRole('admin', 'editor');
        $oldStatus = $post->status;
        $before = $post->only(['title', 'excerpt', 'body', 'status', 'category_id', 'tags']);
        PostRevision::create(['post_id' => $post->id, 'edited_by' => $user->id, 'title' => $post->title, 'excerpt' => $post->excerpt, 'body' => $post->body, 'tags' => $post->tags, 'change_note' => $request->input('change_note')]);
        if ($data['title'] !== $post->title) {
            $data['slug'] = $this->uniqueSlug($data['title'], $post->id);
        }
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }
        $submit = $request->boolean('submit_for_review');
        if ($isReviewer) {
            $data['status'] = $data['status'] === 'published' ? (empty($data['scheduled_for']) ? 'published' : 'scheduled') : 'draft';
            $data['published_at'] = $data['status'] === 'published' ? ($post->published_at ?? now()) : null;
        } else {
            $data['status'] = $submit ? 'pending_review' : 'draft';
            $data['submitted_at'] = $submit ? now() : null;
            $data['published_at'] = null;
        }
        $post->update($data);
        $post->categories()->sync($categoryIds);
        $audit->record($user->id, 'post.updated', $post, $before, $post->only(['title', 'excerpt', 'body', 'status', 'category_id', 'tags']), $request);
        $post->coauthors()->sync($request->input('coauthors', []));
        $this->syncGallery($post, $request);
        $this->savePoll($post, $request);
        $this->saveTranslationsAndReferences($post, $request);
        if ($oldStatus !== 'published' && $post->status === 'published') {
            $this->announce($post, $points, $webhooks);
        }

        return redirect()->route('admin.posts.edit', $post)->with('success', $post->status === 'pending_review' ? 'Yazınız editör incelemesine gönderildi.' : 'Yazı güncellendi.');
    }

    public function autosave(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'editor', 'author'), 403);
        $data = $request->validate(['id' => ['nullable', 'integer', 'exists:posts,id'], 'title' => ['nullable', 'string', 'max:180'], 'category_id' => ['nullable', 'exists:categories,id'], 'excerpt' => ['nullable', 'string', 'max:500'], 'body' => ['nullable', 'string', 'max:100000'], 'tags' => ['nullable', 'string', 'max:500']]);
        $post = isset($data['id']) ? Post::findOrFail($data['id']) : new Post;
        if ($post->exists) {
            $this->authorizePost($post);
        }
        $title = trim($data['title'] ?? '') ?: 'Adsız taslak';
        $attributes = ['title' => $title, 'slug' => $post->exists ? $post->slug : $this->uniqueSlug($title), 'category_id' => $data['category_id'] ?? $post->category_id ?? Category::query()->value('id'), 'excerpt' => $data['excerpt'] ?? '', 'body' => $data['body'] ?? '', 'tags' => $this->tags($data['tags'] ?? ''), 'status' => 'draft', 'user_id' => $user->id, 'preview_token' => $post->preview_token ?: Str::random(48)];
        if (! $attributes['category_id']) {
            return response()->json(['message' => 'Önce bir keşif alanı ekleyin.'], 422);
        }
        $post->fill($attributes)->save();

        return response()->json(['id' => $post->id, 'message' => 'Taslak kaydedildi.']);
    }

    public function review(Request $request, Post $post, GamificationService $points, AuditLogger $audit, WebhookDispatcher $webhooks): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'editor_note' => ['nullable', 'string', 'max:2000']]);
        $scheduled = $data['decision'] === 'approve' && $post->scheduled_for?->isFuture();
        $before = $post->only(['status', 'editor_note', 'reviewed_by']);
        $post->update(['status' => $data['decision'] === 'approve' ? ($scheduled ? 'scheduled' : 'published') : 'changes_requested', 'published_at' => $data['decision'] === 'approve' && ! $scheduled ? now() : null, 'editor_note' => $data['editor_note'] ?? null, 'reviewed_by' => $request->user()->id]);
        $audit->record($request->user()->id, 'post.reviewed', $post, $before, $post->only(['status', 'editor_note', 'reviewed_by']), $request);
        if ($data['decision'] === 'approve' && ! $scheduled) {
            $this->announce($post, $points, $webhooks);
        }

        return back()->with('success', $data['decision'] === 'approve' ? 'Yazı onaylandı ve yayımlandı.' : 'Yazı revizyon için yazara geri gönderildi.');
    }

    public function restore(Request $request, Post $post, PostRevision $revision): RedirectResponse
    {
        $this->authorizePost($post);
        abort_unless($revision->post_id === $post->id, 404);
        PostRevision::create(['post_id' => $post->id, 'edited_by' => $request->user()->id, 'title' => $post->title, 'excerpt' => $post->excerpt, 'body' => $post->body, 'tags' => $post->tags, 'change_note' => 'Geri yükleme öncesi yedek']);
        $post->update(['title' => $revision->title, 'excerpt' => $revision->excerpt, 'body' => $revision->body, 'tags' => $revision->tags, 'slug' => $this->uniqueSlug($revision->title, $post->id), 'status' => $request->user()->hasRole('admin', 'editor') ? $post->status : 'draft']);

        return back()->with('success', 'Eski sürüm geri yüklendi.');
    }

    public function preview(Post $post, string $token): View
    {
        abort_unless(hash_equals((string) $post->preview_token, $token), 404);
        $post->load(['author', 'category', 'comments.author', 'poll']);

        return view('blog.show', ['post' => $post, 'related' => collect(), 'readingMinutes' => $post->estimated_reading_minutes]);
    }

    public function calendar(Request $request): View
    {
        $month = Carbon::createFromFormat('Y-m', (string) $request->query('month', now()->format('Y-m')))->startOfMonth();
        $posts = Post::with('author')->whereNotNull('scheduled_for')->whereBetween('scheduled_for', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->orderBy('scheduled_for')->get()->groupBy(fn (Post $post) => $post->scheduled_for->format('Y-m-d'));

        return view('admin.calendar', compact('month', 'posts'));
    }

    public function destroy(Request $request, Post $post, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePost($post);
        $audit->record($request->user()->id, 'post.deleted', $post, $post->only(['title', 'status']), null, $request);
        $post->delete();

        return back()->with('success', 'Yazı silindi.');
    }

    public function moderation(): View
    {
        return view('admin.moderation', ['comments' => Comment::with(['author', 'post'])->where('moderation_status', 'pending')->latest()->paginate(25)]);
    }

    public function moderateBulk(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer', 'distinct', 'exists:comments,id'], 'decision' => ['required', 'in:approve,reject']]);
        $comments = Comment::whereIn('id', $data['ids'])->where('moderation_status', 'pending')->get();
        foreach ($comments as $comment) {
            $comment->update(['moderation_status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'approved' => $data['decision'] === 'approve']);
            $audit->record($request->user()->id, 'comment.'.$data['decision'], $comment, ['moderation_status' => 'pending'], ['moderation_status' => $comment->moderation_status], $request);
        }

        return back()->with('success', $comments->count().' yorum için toplu karar kaydedildi.');
    }

    public function maintenance(Request $request): RedirectResponse
    {
        $request->boolean('enabled') ? Storage::disk('local')->put('maintenance.flag', '1') : Storage::disk('local')->delete('maintenance.flag');

        return back()->with('success', 'Bakım modu güncellendi.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate(['title' => ['required', 'string', 'min:5', 'max:180'], 'category_id' => ['required', 'exists:categories,id'], 'category_ids' => ['nullable', 'array', 'max:20'], 'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'], 'meta_title' => ['nullable', 'string', 'max:180'], 'meta_description' => ['nullable', 'string', 'max:320'], 'series_id' => ['nullable', 'exists:article_series,id'], 'series_order' => ['nullable', 'integer', 'min:1', 'max:500'], 'gallery_ids' => ['nullable', 'array', 'max:20'], 'gallery_ids.*' => ['integer', 'exists:media_assets,id'], 'excerpt' => ['required', 'string', 'min:20', 'max:500'], 'body' => ['required', 'string', 'min:80'], 'tags' => ['nullable', 'string', 'max:500'], 'status' => ['required', 'in:draft,published'], 'scheduled_for' => ['nullable', 'date', 'after:now'], 'coauthors' => ['nullable', 'array'], 'coauthors.*' => ['integer', 'exists:users,id'], 'poll_question' => ['nullable', 'string', 'max:240'], 'poll_options' => ['nullable', 'string', 'max:1000'], 'change_note' => ['nullable', 'string', 'max:180'], 'cover_image' => ['nullable', 'image', 'max:4096']]);
        $request->validate([
            'translation_title' => ['nullable', 'string', 'max:180'],
            'translation_excerpt' => ['nullable', 'string', 'max:500'],
            'translation_body' => ['nullable', 'string', 'max:100000'],
            'reference_source' => ['nullable', 'string', 'max:180'],
            'reference_title' => ['nullable', 'string', 'max:240'],
            'reference_url' => ['nullable', 'url', 'max:2048'],
            'reference_quote' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['tags'] = $this->tags($data['tags'] ?? '');

        return $data;
    }

    private function saveTranslationsAndReferences(Post $post, Request $request): void
    {
        $title = trim((string) $request->input('translation_title'));
        $body = trim((string) $request->input('translation_body'));
        if ($title !== '' && $body !== '') {
            $post->translations()->updateOrCreate(['locale' => 'en'], ['title' => $title, 'excerpt' => $request->input('translation_excerpt') ?: $post->excerpt, 'body' => $body, 'tags' => $post->tags]);
        }

        $source = trim((string) $request->input('reference_source'));
        $referenceTitle = trim((string) $request->input('reference_title'));
        $url = trim((string) $request->input('reference_url'));
        if ($source !== '' && $referenceTitle !== '' && $url !== '') {
            $post->references()->updateOrCreate(['url' => $url], ['source_name' => $source, 'title' => $referenceTitle, 'quote' => $request->input('reference_quote'), 'position' => 0]);
        }
    }

    private function syncGallery(Post $post, Request $request): void
    {
        $ids = array_map('intval', $request->input('gallery_ids', []));
        $owned = MediaAsset::whereIn('id', $ids)->where('user_id', $request->user()->id)->pluck('id')->all();
        abort_if(count($owned) !== count(array_unique($ids)), 403, 'Yalnızca kendi medya kütüphanenizdeki görselleri ekleyebilirsiniz.');
        $post->gallery()->sync(collect($owned)->values()->mapWithKeys(fn (int $id, int $index) => [$id => ['position' => $index]])->all());
    }

    private function tags(string $value): array
    {
        return collect(explode(',', $value))->map(fn ($tag) => trim($tag))->filter()->unique(fn ($tag) => mb_strtolower($tag))->take(12)->values()->all();
    }

    private function savePoll(Post $post, Request $request): void
    {
        $question = trim((string) $request->input('poll_question'));
        $options = collect(preg_split('/\r?\n/', (string) $request->input('poll_options')))->map(fn ($option) => trim($option))->filter()->unique()->take(8)->values()->all();
        if ($question !== '' && count($options) >= 2) {
            $post->poll()->updateOrCreate([], ['question' => $question, 'options' => $options, 'is_active' => true]);
        } elseif ($question === '') {
            $post->poll()?->delete();
        }
    }

    private function authorizePost(Post $post): void
    {
        abort_unless(auth()->user()->hasRole('admin', 'editor') || $post->user_id === auth()->id() || $post->coauthors()->whereKey(auth()->id())->exists(), 403);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'kesif-yazisi';
        $slug = $base;
        $counter = 2;
        while (Post::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    private function announce(Post $post, GamificationService $points, WebhookDispatcher $webhooks): void
    {
        $post->load('author');
        $followers = $post->author->followers;
        foreach ($followers as $follower) {
            if ($follower->notification_preferences['author_posts'] ?? true) {
                $follower->notify(new AuthorPublishedPost($post));
            }
        }
        foreach ($post->coauthors as $author) {
            $points->award($author, 'published:'.$post->id, 5, 'Bir yazısı yayımlandı');
        }
        $points->award($post->author, 'published:'.$post->id, 5, 'Bir yazısı yayımlandı');
        BlogController::announce($post);
        $webhooks->postPublished($post);
    }
}
