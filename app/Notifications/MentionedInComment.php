<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentionedInComment extends Notification
{
    use Queueable;

    public function __construct(public Comment $comment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'mention', 'title' => 'Bir yorumda sizden bahsedildi', 'author' => $this->comment->author->name, 'url' => route('post.show', $this->comment->post).'#yorum-'.$this->comment->id];
    }
}
