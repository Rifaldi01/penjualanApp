<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\RentalIntegrationPushNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class RentalIntegrationPush
{
    public static function send($users, string $title, string $message, string $url, string $tag): void
    {
        if (!config('webpush.vapid.public_key') || !config('webpush.vapid.private_key')) {
            Log::warning('Web Push tidak dikirim karena konfigurasi VAPID belum lengkap.', [
                'tag' => $tag,
            ]);
            return;
        }

        $recipients = $users instanceof Collection ? $users : collect($users);
        $recipients = $recipients->filter(fn ($user) => $user instanceof User)->values();

        if ($recipients->isEmpty()) {
            Log::info('Web Push tidak memiliki penerima yang valid.', [
                'tag' => $tag,
            ]);
            return;
        }

        foreach ($recipients as $recipient) {
            try {
                $subscriptionCount = $recipient->pushSubscriptions()->count();

                if ($subscriptionCount === 0) {
                    Log::warning('Web Push dilewati karena user belum memiliki subscription aktif.', [
                        'user_id' => $recipient->getKey(),
                        'tag' => $tag,
                    ]);
                    continue;
                }

                Log::info('Memulai pengiriman Web Push.', [
                    'user_id' => $recipient->getKey(),
                    'subscription_count' => $subscriptionCount,
                    'tag' => $tag,
                ]);

                Notification::send(
                    $recipient,
                    new RentalIntegrationPushNotification($title, $message, $url, $tag)
                );

                Log::info('Web Push selesai diproses oleh notification channel.', [
                    'user_id' => $recipient->getKey(),
                    'tag' => $tag,
                ]);
            } catch (\Throwable $exception) {
                Log::error('Pengiriman Web Push gagal untuk salah satu penerima.', [
                    'user_id' => $recipient->getKey(),
                    'tag' => $tag,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }
}
