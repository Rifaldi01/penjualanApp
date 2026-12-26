<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RentalAccessoryMapping;
use App\Models\RentalIntegrationTransfer;
use App\Models\RentalItemMapping;
use App\Models\Accessories;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RentalIntegrationApiController extends Controller
{
    public function catalog(): JsonResponse
    {
        $accessories = RentalAccessoryMapping::with('accessory')
            ->where('remote_system', 'rental')
            ->get()
            ->filter(fn ($mapping) => $mapping->accessory && (int) $mapping->accessory->stok > 0)
            ->map(fn ($mapping) => [
                'item_type' => 'accessory',
                'remote_item_id' => (int) $mapping->accessories_id,
                'integration_uuid' => $mapping->integration_uuid,
                'name' => $mapping->accessory->name,
                'quantity' => (int) $mapping->accessory->stok,
            ])->values();

        $items = RentalItemMapping::with('item')
            ->where('remote_system', 'rental')
            ->get()
            ->filter(fn ($mapping) => $mapping->item !== null)
            ->map(fn ($mapping) => [
                'item_type' => 'item',
                'remote_item_id' => (int) $mapping->item_id,
                'integration_uuid' => $mapping->integration_uuid,
                'name' => $mapping->item->name,
                'serial_number' => $mapping->serial_number,
                'quantity' => 1,
            ])->values();

        return response()->json([
            'system' => 'penjualan',
            'generated_at' => now()->toISOString(),
            'accessories' => $accessories,
            'items' => $items,
        ]);
    }

    public function storeTransfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transfer_uuid' => ['required', 'uuid'],
            'requester_system' => ['required', Rule::in(['rental'])],
            'provider_system' => ['required', Rule::in(['penjualan'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.item_type' => ['required', Rule::in(['accessory', 'item'])],
            'lines.*.remote_item_id' => ['required', 'integer', 'min:1'],
            'lines.*.integration_uuid' => ['required', 'uuid'],
            'lines.*.name' => ['required', 'string', 'max:255'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:120'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $mapped = [];
        foreach ($data['lines'] as $index => $line) {
            if ($line['item_type'] === 'accessory') {
                $mapping = RentalAccessoryMapping::where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_system', 'rental')
                    ->where('accessories_id', $line['remote_item_id'])
                    ->first();

                if (!$mapping) {
                    return response()->json(['message' => 'Mapping Accessories tidak ditemukan.', 'line' => $index], 422);
                }

                $accessory = Accessories::whereKey($mapping->accessories_id)->first();
                if (!$accessory) {
                    return response()->json(['message' => 'Accessories lokal tidak ditemukan.', 'line' => $index], 422);
                }

                $line['accessories_id'] = $accessory->id;
                $line['item_id'] = null;
            } else {
                if (empty($line['serial_number']) || (int) $line['quantity'] !== 1) {
                    return response()->json(['message' => 'Setiap Item wajib memiliki nomor seri dan quantity satu.', 'line' => $index], 422);
                }

                $mapping = RentalItemMapping::where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_system', 'rental')
                    ->where('item_id', $line['remote_item_id'])
                    ->where('serial_number', $line['serial_number'])
                    ->first();

                if (!$mapping || !Item::whereKey($mapping->item_id)->where('no_seri', $line['serial_number'])->exists()) {
                    return response()->json(['message' => 'Mapping Item tidak ditemukan atau nomor seri tidak cocok.', 'line' => $index], 422);
                }

                $line['item_id'] = $mapping->item_id;
                $line['accessories_id'] = null;
            }

            $mapped[] = $line;
        }

        $requestHash = hash('sha256', json_encode([
            'requester_system' => $data['requester_system'],
            'provider_system' => $data['provider_system'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'lines' => $data['lines'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $transfer = DB::transaction(function () use ($data, $mapped, $requestHash) {
                $existing = RentalIntegrationTransfer::where('transfer_uuid', $data['transfer_uuid'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    abort_unless(
                        hash_equals((string) data_get($existing->metadata, 'request_hash'), $requestHash),
                        409,
                        'Transfer UUID sudah digunakan dengan payload berbeda.'
                    );

                    return $existing->load('lines');
                }

                $transfer = RentalIntegrationTransfer::create([
                    'transfer_uuid' => $data['transfer_uuid'],
                    'direction' => 'incoming',
                    'requester_system' => 'rental',
                    'provider_system' => 'penjualan',
                    'status' => 'pending',
                    'reference' => $data['reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'metadata' => ['request_hash' => $requestHash, 'received_via_api' => true],
                ]);

                foreach ($mapped as $line) {
                    $transfer->lines()->create([
                        'item_type' => $line['item_type'],
                        'remote_item_id' => $line['remote_item_id'],
                        'integration_uuid' => $line['integration_uuid'],
                        'accessories_id' => $line['accessories_id'],
                        'item_id' => $line['item_id'],
                        'name' => $line['name'],
                        'serial_number' => $line['serial_number'] ?? null,
                        'quantity' => $line['quantity'],
                    ]);
                }

                return $transfer->load('lines');
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            $existing = RentalIntegrationTransfer::with('lines')->where('transfer_uuid', $data['transfer_uuid'])->first();
            if (!$existing || !hash_equals((string) data_get($existing->metadata, 'request_hash'), $requestHash)) {
                throw $exception;
            }
            $transfer = $existing;
        }

        return response()->json([
            'message' => 'Transfer request accepted.',
            'transfer_uuid' => $transfer->transfer_uuid,
            'status' => $transfer->status,
        ], 202);
    }

    public function updateStatus(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'preparing', 'shipped', 'received', 'returned', 'cancelled'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $transfer = DB::transaction(function () use ($data, $uuid) {
            $transfer = RentalIntegrationTransfer::where('transfer_uuid', $uuid)->lockForUpdate()->firstOrFail();

            abort_unless($transfer->direction === 'outgoing', 409, 'Callback status hanya berlaku untuk permintaan Penjualan ke Rental.');

            $transitions = [
                'pending' => ['approved', 'rejected', 'cancelled'],
                'approved' => ['preparing', 'shipped', 'cancelled'],
                'preparing' => ['shipped', 'cancelled'],
                'shipped' => ['received'],
                'received' => ['returned'],
            ];

            if ($transfer->status === $data['status']) {
                return $transfer;
            }

            abort_unless(in_array($data['status'], $transitions[$transfer->status] ?? [], true), 422, 'Transisi status transfer tidak valid.');

            $updates = ['status' => $data['status']];
            if ($data['status'] === 'approved') $updates['approved_at'] = now();
            if ($data['status'] === 'shipped') $updates['shipped_at'] = now();
            if ($data['status'] === 'received') $updates['received_at'] = now();
            if ($data['status'] === 'returned') $updates['returned_at'] = now();
            if (array_key_exists('reference', $data)) $updates['reference'] = $data['reference'];
            if (array_key_exists('notes', $data)) $updates['notes'] = $data['notes'];

            $transfer->update($updates);
            return $transfer->fresh();
        });

        return response()->json([
            'transfer_uuid' => $transfer->transfer_uuid,
            'status' => $transfer->status,
        ]);
    }
}
