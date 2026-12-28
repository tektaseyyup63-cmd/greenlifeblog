<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\PointEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public function award(User $user, string $key, int $amount, string $reason): void
    {
        DB::transaction(function () use ($user, $key, $amount, $reason): void {
            $event = PointEvent::firstOrCreate(['user_id' => $user->id, 'event_key' => $key], ['points' => $amount, 'reason' => $reason]);
            if ($event->wasRecentlyCreated) {
                $user->increment('points', $amount);
            }
            $user->badges()->syncWithoutDetaching(Badge::where('points_required', '<=', $user->fresh()->points)->pluck('id')->all());
        });
    }
}
