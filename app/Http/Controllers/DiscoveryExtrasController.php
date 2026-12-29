<?php

namespace App\Http\Controllers;

use App\Models\ArticleSeries;
use App\Models\Category;
use App\Models\HistoricalEvent;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DiscoveryExtrasController extends Controller
{
    public function today(): View
    {
        return view('blog.today-in-history', ['events' => HistoricalEvent::where('month', now()->month)->where('day', now()->day)->orderBy('year')->get()]);
    }

    public function compass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'exists:categories,slug'],
        ]);

        $categories = Category::query()
            ->whereHas('posts', fn (Builder $query): Builder => $query->published())
            ->orderBy('name')
            ->get(['name', 'slug']);
        $selectedCategory = isset($validated['category'])
            ? Category::query()->where('slug', $validated['category'])->first()
            : null;
        $postQuery = Post::query()->published()->with('category');

        if ($selectedCategory) {
            $postQuery->where(function (Builder $query) use ($selectedCategory): void {
                $query->where('category_id', $selectedCategory->id)
                    ->orWhereHas('categories', fn (Builder $categoriesQuery): Builder => $categoriesQuery->whereKey($selectedCategory->id));
            });
        }

        $post = $postQuery->inRandomOrder()->first();
        $categoryImages = [
            'bilimsel-kesifler' => 'photo-1532094349884-543bc11b234d',
            'tarih' => 'photo-1461360228754-6e81c478b882',
            'psikoloji' => 'photo-1499209974431-9dddcece7f88',
            'ilginc-bilgiler' => 'photo-1519681393784-d120267933ba',
            'insan-ve-evren' => 'photo-1451187580459-43490279c0fa',
            'uzay-ve-gokyuzu' => 'photo-1446776811953-b23d57bd21aa',
            'okyanuslar-ve-ormanlar' => 'photo-1518837695005-2083093ee35b',
        ];

        return response()->json([
            'categories' => $categories->map(fn (Category $category): array => [
                'name' => $category->name,
                'slug' => $category->slug,
            ])->values(),
            'post' => $post ? [
                'title' => $post->title,
                'category' => $post->category->name,
                'excerpt' => $post->excerpt,
                'url' => route('post.show', $post),
                'image_url' => $post->cover_image
                    ? Storage::disk('public')->url($post->cover_image)
                    : 'https://images.unsplash.com/'.($categoryImages[$post->category->slug] ?? 'photo-1470770841072-f978cf4d019e').'?auto=format&fit=crop&w=1000&q=82',
            ] : null,
        ]);
    }

    public function rss(): Response
    {
        $posts = Post::published()->with('category')->latest('published_at')->take(40)->get();

        return response()->view('feeds.rss', compact('posts'))->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        $posts = Post::published()->latest('published_at')->get();

        return response()->view('feeds.sitemap', ['posts' => $posts, 'series' => ArticleSeries::query()->whereHas('posts', fn ($q) => $q->published())->get(), 'categories' => Category::all()])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
