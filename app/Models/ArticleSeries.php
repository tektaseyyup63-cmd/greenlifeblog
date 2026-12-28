<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleSeries extends Model
{
    protected $fillable = ['user_id', 'title', 'slug', 'description'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'series_id')->orderBy('series_order')->orderBy('published_at');
    }
}
