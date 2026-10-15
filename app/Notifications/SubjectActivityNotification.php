<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubjectActivityNotification extends Notification
{
    use Queueable;

    /** @param array{title: string, message: string, url: string, activity: string} $details */
    public function __construct(private readonly array $details) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string, url: string, activity: string} */
    public function toArray(object $notifiable): array
    {
        return $this->details;
    }
}
