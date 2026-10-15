<?php

namespace App\Console\Commands;

use App\Actions\Announcements\NotifyCampusAnnouncement;
use App\Models\CampusAnnouncement;
use Illuminate\Console\Command;

class NotifyDueCampusAnnouncements extends Command
{
    protected $signature = 'campus-announcements:notify-due';

    protected $description = 'Notify active portal users when scheduled campus announcements go live';

    public function handle(NotifyCampusAnnouncement $notifier): int
    {
        CampusAnnouncement::query()->whereNotNull('published_at')->where('published_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereNull('notification_sent_at')->orderBy('id')->chunkById(100, function ($announcements) use ($notifier): void {
                foreach ($announcements as $announcement) {
                    $notifier->handle($announcement);
                }
            });

        return self::SUCCESS;
    }
}
