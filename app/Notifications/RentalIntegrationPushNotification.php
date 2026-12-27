<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class RentalIntegrationPushNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $title,
        private string $message,
        private string $url,
        private string $tag
    ) {}

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return WebPushMessage::create()
            ->title($this->title)
            ->body($this->message)
            ->icon('/favicon.ico')
            ->badge('/favicon.ico')
            ->tag($this->tag)
            ->data(['url' => $this->url]);
    }
}
