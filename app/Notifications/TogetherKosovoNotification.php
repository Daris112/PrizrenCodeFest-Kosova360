<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TogetherKosovoNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $event,
        private readonly array $data = [],
    ) {}

    public function via(object $notifiable): array
    {
        $category = str_starts_with($this->event, 'activity.') || str_starts_with($this->event, 'achievement.')
            ? 'volunteering'
            : 'projects';

        return $notifiable instanceof User && $notifiable->receivesInAppNotification($category)
            ? ['database']
            : [];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['event' => $this->event] + $this->data;
    }
}
