<?php

namespace App\Http\Controllers;

use App\Models\ArticleSeries;
use App\Models\Category;
use App\Models\HistoricalEvent;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DiscoveryExtrasController extends Controller
{
    public function today(): View
    {
        return view('blog.today-in-history', ['events' => HistoricalEvent::where('month', now()->month)->where('day', now()->day)->orderBy('year')->get()]);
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
