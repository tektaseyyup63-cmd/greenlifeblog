<?php

namespace App\Http\Controllers;

use App\Models\ArticleSeries;
use App\Models\MaintenanceWindow;
use App\Models\Post;
use App\Models\WebhookEndpoint;
use App\Services\WebhookDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.integrations', ['endpoints' => $request->user()->webhookEndpoints()->latest()->get(), 'series' => ArticleSeries::withCount('posts')->latest()->get(), 'windows' => MaintenanceWindow::latest('starts_at')->take(10)->get()]);
    }

    public function scheduleMaintenance(Request $request): RedirectResponse
    {
        $data = $request->validate(['starts_at' => ['required', 'date', 'after:now'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'message' => ['required', 'string', 'max:240']]);
        MaintenanceWindow::create([...$data, 'created_by' => $request->user()->id, 'is_active' => true]);

        return back()->with('success', 'Bakım zamanı planlandı.');
    }

    public function cancelMaintenance(MaintenanceWindow $window): RedirectResponse
    {
        $window->update(['is_active' => false]);

        return back()->with('success', 'Planlı bakım iptal edildi.');
    }

    public function saveWebhook(Request $request, WebhookDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'url' => ['required', 'url', 'max:2048'], 'secret' => ['nullable', 'string', 'max:180'], 'events' => ['required', 'array', 'min:1'], 'events.*' => ['required', 'in:post.published'], 'is_active' => ['nullable', 'boolean']]);
        abort_unless($dispatcher->safeUrl($data['url']), 422, 'Webhook adresi herkese açık ve HTTPS kullanan bir sunucu olmalıdır.');
        $request->user()->webhookEndpoints()->create([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Webhook bağlantısı kaydedildi.');
    }

    public function deleteWebhook(Request $request, WebhookEndpoint $endpoint): RedirectResponse
    {
        abort_unless($endpoint->user_id === $request->user()->id || $request->user()->hasRole('admin'), 403);
        $endpoint->delete();

        return back()->with('success', 'Webhook bağlantısı silindi.');
    }

    public function saveSeries(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'min:3', 'max:160'], 'description' => ['nullable', 'string', 'max:1000']]);
        $base = Str::slug($data['title']);
        $slug = $base;
        $counter = 2;
        while (ArticleSeries::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }
        ArticleSeries::create(['user_id' => $request->user()->id, 'title' => $data['title'], 'slug' => $slug, 'description' => $data['description'] ?? null]);

        return back()->with('success', 'Yazı dizisi oluşturuldu.');
    }

    public function series(string $slug): View
    {
        $series = ArticleSeries::where('slug', $slug)->firstOrFail();
        $posts = $series->posts()->published()->with(['author', 'category'])->paginate(12);

        return view('blog.series', compact('series', 'posts'));
    }

    public function exportPost(Post $post, string $format)
    {
        abort_unless(auth()->user()->hasRole('admin', 'editor') || $post->user_id === auth()->id(), 403);
        abort_unless(in_array($format, ['json', 'md'], true), 404);
        $filename = $post->slug.'.'.($format === 'md' ? 'md' : 'json');
        $content = $format === 'json'
            ? json_encode($post->load(['translations', 'references', 'gallery'])->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : '# '.$post->title."\n\n> ".$post->excerpt."\n\n".$post->body;

        return response($content)->header('Content-Type', $format === 'json' ? 'application/json; charset=UTF-8' : 'text/markdown; charset=UTF-8')->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function importPost(Request $request): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:json,md,markdown,txt', 'max:2048'], 'category_id' => ['required', 'exists:categories,id']]);
        $contents = file_get_contents($data['file']->getRealPath());
        $title = pathinfo($data['file']->getClientOriginalName(), PATHINFO_FILENAME);
        $excerpt = 'İçe aktarılan taslak yazı.';
        if ($data['file']->getClientOriginalExtension() === 'json') {
            $payload = json_decode($contents, true);
            if (! is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
                return back()->withErrors(['file' => 'JSON dosyası okunamadı.']);
            }
            $title = $payload['title'] ?? $title;
            $excerpt = $payload['excerpt'] ?? $excerpt;
            $contents = $payload['body'] ?? '';
        } else {
            $contents = preg_replace('/^#\s+[^\r\n]+\s*/u', '', $contents, 1) ?? $contents;
        }
        validator(['title' => $title, 'body' => $contents], ['title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'min:20', 'max:100000']])->validate();
        Post::create(['user_id' => $request->user()->id, 'category_id' => $data['category_id'], 'title' => $title, 'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)), 'excerpt' => Str::limit($excerpt, 500), 'body' => $contents, 'status' => 'draft', 'preview_token' => Str::random(48)]);

        return redirect()->route('admin.index')->with('success', 'İçerik taslak olarak içe aktarıldı.');
    }
}
