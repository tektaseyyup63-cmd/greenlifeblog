<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaAsset extends Model
{
    protected $fillable = ['user_id', 'original_name', 'path', 'mime_type', 'size', 'alt_text'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
