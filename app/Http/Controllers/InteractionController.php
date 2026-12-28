<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\CommentReport;
use App\Models\Post;
use App\Models\PostReaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    public function postReaction(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->status === 'published', 404);
        $data = $request->validate(['reaction' => ['required', 'in:like,dislike']]);
        $reaction = PostReaction::firstOrNew(['post_id' => $post->id, 'user_id' => $request->user()->id]);
        if ($reaction->exists && $reaction->reaction === $data['reaction']) {
            $reaction->delete();
        } else {
            $reaction->reaction = $data['reaction'];
            $reaction->save();
        }

        return back()->with('success', 'Yazı tepkiniz güncellendi.');
    }

    public function commentReaction(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->moderation_status === 'approved' && ! $comment->is_hidden, 404);
        $data = $request->validate(['reaction' => ['required', 'in:like,dislike']]);
        $reaction = CommentReaction::firstOrNew(['comment_id' => $comment->id, 'user_id' => $request->user()->id]);
        if ($reaction->exists && $reaction->reaction === $data['reaction']) {
            $reaction->delete();
        } else {
            $reaction->reaction = $data['reaction'];
            $reaction->save();
        }

        return back()->with('success', 'Yorum tepkiniz güncellendi.');
    }

    public function updateComment(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorizeComment($request, $comment);
        $data = $request->validate(['body' => ['required', 'string', 'min:3', 'max:1500']]);
        $comment->update(['body' => $data['body']]);

        return back()->with('success', 'Yorumunuz güncellendi.');
    }

    public function destroyComment(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorizeComment($request, $comment);
        $comment->delete();

        return back()->with('success', 'Yorum silindi.');
    }

    public function reportComment(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->moderation_status === 'approved' && ! $comment->is_hidden, 404);
        $data = $request->validate(['reason' => ['required', 'in:spam,harassment,misinformation,other'], 'details' => ['nullable', 'string', 'max:1000']]);
        CommentReport::updateOrCreate(
            ['comment_id' => $comment->id, 'user_id' => $request->user()->id],
            ['reason' => $data['reason'], 'details' => $data['details'] ?? null, 'status' => 'open', 'reviewed_by' => null, 'reviewed_at' => null],
        );

        return back()->with('success', 'Yorum bildiriminiz moderasyon kuyruğuna eklendi.');
    }

    private function authorizeComment(Request $request, Comment $comment): void
    {
        abort_unless($request->user()->hasRole('admin', 'editor') || $request->user()->id === $comment->user_id, 403);
    }
}
