<?php

use App\Models\IntegrationOutbox;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('integration:dispatch-outbox', function () {
    $events = IntegrationOutbox::whereIn('status', ['pending', 'failed'])
        ->where(function ($query) {
            $query->whereNull('available_at')->orWhere('available_at', '<=', now());
        })
        ->orderBy('id')->limit(25)->get();

    foreach ($events as $event) {
        $base = rtrim((string) config('services.adhijasa_integration.partner_url'), '/');
        $token = (string) config('services.adhijasa_integration.token');

        if ($base === '' || $token === '') {
            $event->update([
                'status' => 'failed',
                'attempts' => $event->attempts + 1,
                'last_error' => 'ADHIJASA_RENTAL_API_URL atau token belum dikonfigurasi.',
                'available_at' => now()->addMinutes(15),
            ]);
            continue;
        }

        try {
            $http = Http::withToken($token)->acceptJson()->timeout(20);
            if ($event->event_type === 'transfer.requested') {
                $response = $http->post($base.'/api/integration/v1/transfers', $event->payload);
            } else {
                $remoteId = data_get($event->payload, 'external_request_id');
                $response = $http->patch($base.'/api/integration/v1/transfers/'.$remoteId.'/status', [
                    'status' => data_get($event->payload, 'status'),
                ]);
            }

            if ($response->successful()) {
                $event->update([
                    'status' => 'processed',
                    'attempts' => $event->attempts + 1,
                    'processed_at' => now(),
                    'last_error' => null,
                ]);
            } else {
                $attempts = $event->attempts + 1;
                $event->update([
                    'status' => 'failed',
                    'attempts' => $attempts,
                    'last_error' => $response->body(),
                    'available_at' => now()->addMinutes(min(60, 2 ** min($attempts, 6))),
                ]);
            }
        } catch (Throwable $exception) {
            $attempts = $event->attempts + 1;
            $event->update([
                'status' => 'failed',
                'attempts' => $attempts,
                'last_error' => $exception->getMessage(),
                'available_at' => now()->addMinutes(min(60, 2 ** min($attempts, 6))),
            ]);
        }
    }

    $this->info($events->count().' event integrasi diproses.');
})->purpose('Dispatch retryable AdhijasaRental integration events');

Schedule::command('integration:dispatch-outbox')->everyMinute()->withoutOverlapping();
