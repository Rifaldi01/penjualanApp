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
                try {
                event(new \App\Events\RentalIntegrationTransferUpdated(
                    (int) $transfer->id,
                    $divisionId,
                    (string) $transfer->direction,
                    (string) $transfer->status
                ));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::error('Broadcast event gagal; proses Web Push tetap dilanjutkan.', [
                    'transfer_id' => $transfer->id,
                    'transfer_uuid' => $transfer->transfer_uuid,
                    'error' => $exception->getMessage(),
                ]);
            }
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
                try {
                event(new \App\Events\RentalIntegrationTransferUpdated(
                    (int) $transfer->id,
                    $divisionId,
                    (string) $transfer->direction,
                    (string) $transfer->status
                ));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::error('Broadcast event gagal; proses Web Push tetap dilanjutkan.', [
                    'transfer_id' => $transfer->id,
                    'transfer_uuid' => $transfer->transfer_uuid,
                    'error' => $exception->getMessage(),
                ]);
            }
            });
        });
        static::created(function (self $transfer) {
            if ($transfer->direction !== 'incoming' || !$transfer->source_division_id) {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                \App\Support\RentalIntegrationPush::send(
                    \App\Models\User::role('gudang')
                        ->where('divisi_id', $transfer->source_division_id)->get(),
                    'Permintaan barang dari Rental',
                    'Ada permintaan barang baru dari '.(IntegrationPartner::where('system_code', $transfer->requester_system)->value('name') ?: $transfer->requester_system).'.',
                    route('gudang.rental-integration.index'),
                    'sales-rental-transfer-'.$transfer->transfer_uuid
                );
            });
        });

        static::updated(function (self $transfer) {
            if (!$transfer->wasChanged('status')) {
                return;
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transfer) {
                if ($transfer->direction === 'incoming' && $transfer->status === 'return_requested' && $transfer->source_division_id) {
                    \App\Support\RentalIntegrationPush::send(
                        \App\Models\User::role('gudang')
                            ->where('divisi_id', $transfer->source_division_id)->get(),
                        'Permintaan retur dari Rental',
                        'Ada pengajuan retur barang dari '.(IntegrationPartner::where('system_code', $transfer->requester_system)->value('name') ?: $transfer->requester_system).'.',
                        route('gudang.rental-integration.index'),
                        'sales-rental-return-'.$transfer->transfer_uuid
                    );
                    return;
                }

                if ($transfer->direction === 'outgoing' && in_array($transfer->status, ['shipped', 'rejected'], true) && $transfer->requested_by) {
                    $approved = $transfer->status === 'shipped';
                    \App\Support\RentalIntegrationPush::send(
                        \App\Models\User::whereKey($transfer->requested_by)->get(),
                        $approved ? 'Permintaan barang disetujui' : 'Permintaan barang ditolak',
                        $approved
                            ? 'Permintaan barang Anda telah disetujui oleh '.(IntegrationPartner::where('system_code', $transfer->provider_system)->value('name') ?: $transfer->provider_system).'.'
                            : 'Permintaan barang Anda ditolak oleh '.(IntegrationPartner::where('system_code', $transfer->provider_system)->value('name') ?: $transfer->provider_system).'.',
                        route('gudang.rental-integration.index'),
                        'sales-rental-result-'.$transfer->transfer_uuid
                    );
                }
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
