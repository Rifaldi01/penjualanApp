<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalIntegrationTransfer extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $transfer) {
            if (blank($transfer->transfer_uuid)) {
                do {
                    $code = 'REQ-'.strtoupper(bin2hex(random_bytes(8)));
                } while (static::where('transfer_uuid', $code)->exists());

                $transfer->transfer_uuid = $code;
            }
        });

        static::created(function (self $transfer) {
            if ($transfer->direction !== 'incoming') {
                return;
            }

            $divisionId = (int) ($transfer->source_division_id ?? 0);
            if ($divisionId <= 0) {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer, $divisionId) {
                event(new \App\Events\RentalIntegrationTransferUpdated(
                    (int) $transfer->id,
                    $divisionId,
                    (string) $transfer->direction,
                    (string) $transfer->status
                ));
            });
        });

        static::updated(function (self $transfer) {
            if (!$transfer->wasChanged('status') || $transfer->status !== 'return_requested' || $transfer->direction !== 'incoming') {
                return;
            }

            $divisionId = (int) ($transfer->source_division_id ?? 0);
            if ($divisionId <= 0) {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer, $divisionId) {
                event(new \App\Events\RentalIntegrationTransferUpdated(
                    (int) $transfer->id,
                    $divisionId,
                    (string) $transfer->direction,
                    (string) $transfer->status
                ));
            });
        });
    }

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'approved_at' => 'datetime',
        'shipped_at' => 'datetime',
        'received_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(RentalIntegrationTransferLine::class, 'transfer_id');
    }
}
