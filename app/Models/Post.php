<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'category_id', 'series_id', 'series_order', 'title', 'slug', 'excerpt', 'body', 'cover_image', 'meta_title', 'meta_description', 'tags', 'status', 'views', 'shares', 'published_at', 'submitted_at', 'scheduled_for', 'preview_token', 'editor_note', 'reviewed_by'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'submitted_at' => 'datetime', 'scheduled_for' => 'datetime', 'tags' => 'array'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function getEstimatedReadingMinutesAttribute(): int
    {
        preg_match_all('/[\p{L}\p{N}]+/u', strip_tags($this->body), $words);

        return max(1, (int) ceil(count($words[0]) / 200));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PostReaction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function coauthors(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class);
    }

    public function poll(): HasOne
    {
        return $this->hasOne(Poll::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    public function references(): HasMany
    {
        return $this->hasMany(PostReference::class)->orderBy('position');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(ArticleSeries::class, 'series_id');
    }

    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'post_gallery')->withPivot('position')->orderBy('position');
    }
}
