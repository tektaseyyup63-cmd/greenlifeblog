<?php

namespace App\Http\Controllers;

use App\Models\SiteAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteAnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements', ['announcements' => SiteAnnouncement::with('creator')->latest()->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        SiteAnnouncement::create($data);

        return back()->with('success', 'Duyuru kaydedildi.');
    }

    public function update(Request $request, SiteAnnouncement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return back()->with('success', 'Duyuru güncellendi.');
    }

    public function destroy(SiteAnnouncement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Duyuru silindi.');
    }

    public function inbox(Request $request): View
    {
        $user = $request->user();
        $announcements = SiteAnnouncement::query()->active()
            ->where(fn ($query) => $query->where('audience_role', 'all')->orWhere('audience_role', $user->role))
            ->whereDoesntHave('recipients', fn ($query) => $query->whereKey($user->id)
                ->where(fn ($pivot) => $pivot->whereNotNull('announcement_user.deleted_at')->orWhereNotNull('announcement_user.dismissed_at')))
            ->with(['recipients' => fn ($query) => $query->whereKey($user->id)])
            ->latest()->paginate(20);

        foreach ($announcements as $announcement) {
            $announcement->recipients()->syncWithoutDetaching([$user->id]);
            $announcement->recipients()->updateExistingPivot($user->id, ['read_at' => now()]);
        }

        return view('community.announcements', compact('announcements'));
    }

    public function dismiss(Request $request, SiteAnnouncement $announcement): RedirectResponse
    {
        abort_unless($announcement->audience_role === 'all' || $announcement->audience_role === $request->user()->role, 404);
        $announcement->recipients()->syncWithoutDetaching([$request->user()->id]);
        $announcement->recipients()->updateExistingPivot($request->user()->id, ['read_at' => now(), 'dismissed_at' => now()]);

        return back()->with('success', 'Duyuru kapatıldı.');
    }

    public function destroyForUser(Request $request, SiteAnnouncement $announcement): RedirectResponse
    {
        abort_unless($announcement->audience_role === 'all' || $announcement->audience_role === $request->user()->role, 404);
        $announcement->recipients()->syncWithoutDetaching([$request->user()->id]);
        $announcement->recipients()->updateExistingPivot($request->user()->id, ['deleted_at' => now(), 'read_at' => now()]);

        return back()->with('success', 'Duyuru listeden kaldırıldı.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:4', 'max:180'],
            'body' => ['required', 'string', 'min:5', 'max:5000'],
            'action_url' => ['nullable', 'url', 'max:2048'],
            'action_text' => ['nullable', 'string', 'max:80'],
            'audience_role' => ['required', 'in:all,reader,author,editor,admin'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'push_enabled' => ['nullable', 'boolean'],
        ]) + ['push_enabled' => $request->boolean('push_enabled')];
    }
}
