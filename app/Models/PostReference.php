<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostReference extends Model
{
    protected $fillable = ['post_id', 'source_name', 'title', 'url', 'quote', 'position'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
