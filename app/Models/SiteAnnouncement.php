<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SiteAnnouncement extends Model
{
    protected $fillable = ['created_by', 'title', 'body', 'action_url', 'action_text', 'audience_role', 'starts_at', 'ends_at', 'push_enabled', 'push_sent_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'push_enabled' => 'boolean', 'push_sent_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_user')->withPivot(['read_at', 'dismissed_at', 'deleted_at'])->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn (Builder $builder) => $builder->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $builder) => $builder->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
