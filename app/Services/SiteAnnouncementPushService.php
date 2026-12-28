<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\SiteAnnouncement;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SiteAnnouncementPushService
{
    public function configured(): bool
    {
        return filled(config('services.webpush.public_key'))
            && filled(config('services.webpush.private_key'))
            && filled(config('services.webpush.subject'));
    }

    public function send(SiteAnnouncement $announcement): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $query = PushSubscription::query()->whereHas('user', fn ($users) => $users
            ->when($announcement->audience_role !== 'all', fn ($roles) => $roles->where('role', $announcement->audience_role)));

        try {
            $webPush = new WebPush(['VAPID' => [
                'subject' => config('services.webpush.subject'),
                'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key'),
            ]], [], 30, ['allow_redirects' => false]);
            $payload = json_encode([
                'title' => $announcement->title,
                'body' => mb_substr(trim(strip_tags($announcement->body)), 0, 180),
                'url' => $announcement->action_url ?: route('announcements.index'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            $query->orderBy('id')->chunkById(100, function ($subscriptions) use ($webPush, $payload): void {
                foreach ($subscriptions as $stored) {
                    $webPush->queueNotification(new Subscription($stored->endpoint, $stored->public_key, $stored->auth_token, $stored->content_encoding), $payload);
                }
            });

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired() || ! $report->isSuccess()) {
                    PushSubscription::where('endpoint', $report->getEndpoint())->delete();
                }
            }

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Scheduled site announcement push failed.', ['announcement_id' => $announcement->id, 'exception' => $exception::class]);

            return false;
        }
    }
}
