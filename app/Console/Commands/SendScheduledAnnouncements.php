<?php

namespace App\Console\Commands;

use App\Models\SiteAnnouncement;
use App\Services\SiteAnnouncementPushService;
use Illuminate\Console\Command;

class SendScheduledAnnouncements extends Command
{
    protected $signature = 'announcements:send-scheduled-push';

    protected $description = 'Başlama zamanı gelen site duyurularının Web Push bildirimlerini gönderir.';

    public function handle(SiteAnnouncementPushService $push): int
    {
        SiteAnnouncement::query()->where('push_enabled', true)->whereNull('push_sent_at')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('id')->chunkById(50, function ($announcements) use ($push): void {
                foreach ($announcements as $announcement) {
                    if ($push->send($announcement)) {
                        $announcement->forceFill(['push_sent_at' => now()])->save();
                    }
                }
            });

        return self::SUCCESS;
    }
}
