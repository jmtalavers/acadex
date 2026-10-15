<?php

namespace App\Actions\Announcements;

use App\Models\CampusAnnouncement;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Support\Facades\DB;

class NotifyCampusAnnouncement
{
    public function handle(CampusAnnouncement $announcement): bool
    {
        return DB::transaction(function () use ($announcement): bool {
            $locked = CampusAnnouncement::query()->lockForUpdate()->findOrFail($announcement->id);
            if ($locked->notification_sent_at !== null || $locked->published_at === null || $locked->published_at->isFuture() || $locked->expires_at?->isPast()) {
                return false;
            }

            User::query()->where('is_active', true)->each(fn (User $user) => $user->notify(new SubjectActivityNotification([
                'title' => 'Campus announcement',
                'message' => $locked->title,
                'url' => '/dashboard',
                'activity' => 'campus_announcement',
            ])));

            $locked->update(['notification_sent_at' => now()]);

            return true;
        });
    }
}
