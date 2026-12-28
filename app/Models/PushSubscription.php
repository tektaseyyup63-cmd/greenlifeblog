<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint', 'public_key', 'auth_token', 'content_encoding'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setEndpointAttribute(string $endpoint): void
    {
        $this->attributes['endpoint'] = $endpoint;
        $this->attributes['endpoint_hash'] = hash('sha256', $endpoint);
    }
}
