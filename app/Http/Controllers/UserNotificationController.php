<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ManagerMessageNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserNotificationController extends Controller
{
    public function index(): View
    {
        $users = User::withCount('notifications')->latest()->paginate(20);

        return view('admin.users', [
            'users' => $users,
            'totalUsers' => User::count(),
        ]);
    }

    public function notify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'action_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $recipients = User::query();
        if ($request->filled('recipient_ids')) {
            $recipientIds = collect($request->input('recipient_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();
            $recipients->whereIn('id', $recipientIds);
        } elseif ($request->filled('role')) {
            $recipients->where('role', $request->input('role'));
        }

        $notification = new ManagerMessageNotification(
            $data['title'],
            $data['message'],
            $data['action_url'] ?? null,
        );

        $count = 0;
        $recipients->each(function (User $user) use ($notification, &$count): void {
            $user->notify($notification);
            $count++;
        });

        return back()->with('success', $count.' kullanıcıya bildirim gönderildi.');
    }
}
