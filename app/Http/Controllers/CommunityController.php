<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommunitySubmission;
use App\Models\MediaAsset;
use App\Models\Poll;
use App\Models\Post;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function follow(Request $request, User $author, GamificationService $points): RedirectResponse
    {
        abort_if($request->user()->is($author), 422, 'Kendinizi takip edemezsiniz.');
        abort_unless($author->hasRole('author', 'editor', 'admin'), 404);
        $attached = $request->user()->following()->syncWithoutDetaching([$author->id]);
        if ($attached['attached'] !== []) {
            $points->award($request->user(), 'follow:'.$author->id, 2, 'Bir yazarı takip etti');
        }

        return back()->with('success', 'Yazar takip listenize eklendi.');
    }

    public function unfollow(Request $request, User $author): RedirectResponse
    {
        $request->user()->following()->detach($author->id);

        return back()->with('success', 'Yazar takip listenizden çıkarıldı.');
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);
        $request->user()->unreadNotifications->markAsRead();

        return view('community.notifications', compact('notifications'));
    }

    public function vote(Request $request, Poll $poll, GamificationService $points): RedirectResponse
    {
        $data = $request->validate(['option_index' => ['required', 'integer', 'between:0,'.(count($poll->options) - 1)]]);
        abort_unless($poll->is_active && $poll->post->status === 'published', 404);
        $poll->votes()->firstOrCreate(['user_id' => $request->user()->id], ['option_index' => $data['option_index']]);
        $points->award($request->user(), 'poll:'.$poll->id, 1, 'Bir ankete katıldı');

        return back()->with('success', 'Oyunuz kaydedildi.');
    }

    public function submissionForm(): View
    {
        return view('community.submit');
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'in:topic,guest_author'], 'title' => ['required', 'string', 'min:5', 'max:180'], 'body' => ['required', 'string', 'min:30', 'max:5000']]);
        CommunitySubmission::create([...$data, 'user_id' => $request->user()->id]);

        return back()->with('success', 'Öneriniz editör ekibine iletildi.');
    }

    public function reviewSubmission(Request $request, CommunitySubmission $submission): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'editor_note' => ['nullable', 'string', 'max:2000']]);
        $submission->update(['status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'editor_note' => $data['editor_note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        if ($data['decision'] === 'approve' && $submission->type === 'guest_author' && $submission->user) {
            $submission->user->update(['role' => 'author']);
        }

        return back()->with('success', 'Başvuru kararı kaydedildi.');
    }

    public function pin(Request $request, Post $post, Comment $comment): RedirectResponse
    {
        abort_unless($comment->post_id === $post->id, 404);
        abort_unless($request->user()->hasRole('admin', 'editor') || $post->user_id === $request->user()->id, 403);
        $comment->update(['is_pinned' => ! $comment->is_pinned]);

        return back()->with('success', 'Yorum sabitleme durumu güncellendi.');
    }

    public function best(Request $request, Post $post, Comment $comment): RedirectResponse
    {
        abort_unless($comment->post_id === $post->id, 404);
        abort_unless($request->user()->hasRole('admin', 'editor') || $post->user_id === $request->user()->id, 403);
        DB::transaction(function () use ($post, $comment): void {
            $post->comments()->update(['is_best' => false]);
            $comment->update(['is_best' => true]);
        });

        return back()->with('success', 'En iyi yanıt seçildi.');
    }

    public function media(Request $request): View
    {
        $assets = MediaAsset::where('user_id', $request->user()->id)->latest()->paginate(24);

        return view('community.media', compact('assets'));
    }

    public function uploadMedia(Request $request): RedirectResponse
    {
        $data = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'], 'alt_text' => ['nullable', 'string', 'max:180']]);
        $file = $data['image'];
        MediaAsset::create(['user_id' => $request->user()->id, 'original_name' => $file->getClientOriginalName(), 'path' => $file->store('media', 'public'), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'alt_text' => $data['alt_text'] ?? null]);

        return back()->with('success', 'Görsel kütüphaneye eklendi.');
    }
}
