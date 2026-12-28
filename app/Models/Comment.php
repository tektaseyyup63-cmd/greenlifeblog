<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    protected $fillable = ['post_id', 'user_id', 'parent_id', 'quoted_comment_id', 'body', 'gif_url', 'approved', 'is_hidden', 'is_pinned', 'is_best', 'moderation_status', 'moderation_reason', 'moderation_score'];

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'is_hidden' => 'boolean', 'is_pinned' => 'boolean', 'is_best' => 'boolean', 'moderation_score' => 'integer'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function quotedComment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quoted_comment_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommentReaction::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }
}
