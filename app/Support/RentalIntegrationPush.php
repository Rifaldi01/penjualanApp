<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\RentalIntegrationPushNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class RentalIntegrationPush
{
    public static function send($users, string $title, string $message, string $url, string $tag): void
    {
        if (!config('webpush.vapid.public_key') || !config('webpush.vapid.private_key')) {
            return;
        }

        $recipients = $users instanceof Collection ? $users : collect($users);
        $recipients = $recipients->filter(fn ($user) => $user instanceof User);

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new RentalIntegrationPushNotification($title, $message, $url, $tag));
        }
    }
}
