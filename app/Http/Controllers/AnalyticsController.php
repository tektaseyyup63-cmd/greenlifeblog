<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\ReadingEvent;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $authors = Post::query()->published()->with('author')->get()->groupBy('user_id')->map(fn ($posts) => [
            'name' => $posts->first()->author->name,
            'views' => $posts->sum('views'),
            'posts' => $posts->count(),
            'comments' => $posts->sum(fn (Post $post): int => $post->comments()->where('moderation_status', 'approved')->count()),
        ])->sortByDesc('views')->take(8)->values();
        $categories = Category::with(['posts' => fn ($query) => $query->published()])->get()->map(fn (Category $category) => [
            'name' => $category->name,
            'views' => $category->posts->sum('views'),
            'posts' => $category->posts->count(),
        ])->sortByDesc('views')->values();
        $hours = array_fill(0, 24, 0);
        ReadingEvent::where('viewed_at', '>=', now()->subDays(30))->get(['viewed_at'])->each(function (ReadingEvent $event) use (&$hours): void {
            $hour = (int) Carbon::parse($event->viewed_at)->format('G');
            $hours[$hour]++;
        });
        $peak = max($hours) ?: 1;
        $auditLogs = AuditLog::with('actor')->latest('created_at')->paginate(12);
        $moderationCount = Comment::where('moderation_status', 'pending')->count();

        return view('admin.analytics', compact('authors', 'categories', 'hours', 'peak', 'auditLogs', 'moderationCount'));
    }

    public function audit(): View
    {
        return view('admin.audit', ['logs' => AuditLog::with('actor')->latest('created_at')->paginate(30)]);
    }
}
