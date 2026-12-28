<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscription extends Model
{
    protected $fillable = [
        'email',
        'status',
        'verification_token_hash',
        'verification_sent_at',
        'verified_at',
        'unsubscribe_token_hash',
        'unsubscribed_at',
    ];

    protected function casts(): array
    {
        return [
            'verification_sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function matchesVerificationToken(string $token): bool
    {
        return $this->status === 'pending'
            && $this->verification_sent_at?->gt(now()->subDay())
            && $this->verification_token_hash !== null
            && hash_equals($this->verification_token_hash, hash('sha256', $token));
    }

    public function matchesUnsubscribeToken(string $token): bool
    {
        return $this->unsubscribe_token_hash !== null
            && hash_equals($this->unsubscribe_token_hash, hash('sha256', $token));
    }
}
