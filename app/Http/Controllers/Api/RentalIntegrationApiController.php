<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RentalAccessoryMapping;
use App\Models\RentalIntegrationTransfer;
use App\Models\RentalItemMapping;
use App\Models\Accessories;
use App\Models\Divisi;
use App\Models\Item;
use App\Models\ItemIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RentalIntegrationApiController extends Controller
{
    public function storeMapping(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        $remoteSystem = $partner?->system_code ?? 'rentaladhijasa';
        $data = $request->validate([
            'item_type' => ['required', Rule::in(['accessory', 'item'])],
            'integration_uuid' => ['required', 'uuid'],
            'local_item_id' => ['required', 'integer', 'min:1'],
            'remote_item_id' => ['required', 'integer', 'min:1'],
            'serial_number' => ['nullable', 'string', 'max:120'],
        ]);

        if ($partner) {
            $permission = $data['item_type'] === 'accessory' ? 'request_accessories' : 'request_items';
            abort_unless($partner->allows($permission), 403, 'Partner tidak memiliki izin membuat mapping untuk jenis barang ini.');
        }

        if ($data['item_type'] === 'accessory') {
            abort_unless(Accessories::whereKey($data['local_item_id'])->exists(), 422, 'Accessories PenjualanApp tidak ditemukan.');
            abort_if(RentalItemMapping::where('integration_uuid', $data['integration_uuid'])->exists(), 409, 'UUID sudah dipakai oleh mapping Item.');

            $mapping = RentalAccessoryMapping::where('remote_system', $remoteSystem)
                ->where(function ($query) use ($data) {
                    $query->where('accessories_id', $data['local_item_id'])
                        ->orWhere('remote_accessories_id', $data['remote_item_id'])
                        ->orWhere('integration_uuid', $data['integration_uuid']);
                })->first();

            if ($mapping && ((int) $mapping->accessories_id !== (int) $data['local_item_id']
                || ($mapping->remote_accessories_id !== null && (int) $mapping->remote_accessories_id !== (int) $data['remote_item_id']))) {
                return response()->json(['message' => 'ID Accessories PenjualanApp atau Rental sudah terhubung ke barang lain.'], 409);
            }

            if ($mapping && RentalAccessoryMapping::where('integration_uuid', $data['integration_uuid'])->where('id', '!=', $mapping->id)->exists()) {
                return response()->json(['message' => 'UUID sudah dipakai mapping Accessories lain.'], 409);
            }

            if (!$mapping) {
                $mapping = RentalAccessoryMapping::create([
                    'accessories_id' => $data['local_item_id'],
                    'remote_accessories_id' => $data['remote_item_id'],
                    'integration_uuid' => $data['integration_uuid'],
                    'remote_system' => $remoteSystem,
                ]);
            } else {
                $mapping->update([
                    'remote_accessories_id' => $data['remote_item_id'],
                    'integration_uuid' => $data['integration_uuid'],
                ]);
            }
        } else {
            if (empty($data['serial_number'])) {
                return response()->json(['message' => 'Nomor seri wajib untuk mapping Item.'], 422);
            }

            abort_unless(Item::whereKey($data['local_item_id'])->where('no_seri', $data['serial_number'])->exists(), 422, 'Item atau nomor seri PenjualanApp tidak cocok.');
            abort_if(RentalAccessoryMapping::where('integration_uuid', $data['integration_uuid'])->exists(), 409, 'UUID sudah dipakai oleh mapping Accessories.');

            $mapping = RentalItemMapping::where('remote_system', $remoteSystem)
                ->where(function ($query) use ($data) {
                    $query->where('item_id', $data['local_item_id'])
                        ->orWhere('remote_item_id', $data['remote_item_id'])
                        ->orWhere('serial_number', $data['serial_number'])
                        ->orWhere('integration_uuid', $data['integration_uuid']);
                })->first();

            if ($mapping && ((int) $mapping->item_id !== (int) $data['local_item_id']
                || ($mapping->remote_item_id !== null && (int) $mapping->remote_item_id !== (int) $data['remote_item_id'])
                || $mapping->serial_number !== $data['serial_number'])) {
                return response()->json(['message' => 'ID Item atau nomor seri sudah terhubung ke barang lain.'], 409);
            }

            if ($mapping && RentalItemMapping::where('integration_uuid', $data['integration_uuid'])->whereKeyNot($mapping->id)->exists()) {
                return response()->json(['message' => 'UUID sudah dipakai mapping Item lain.'], 409);
            }

            if (!$mapping) {
                $mapping = RentalItemMapping::create([
                    'item_id' => $data['local_item_id'],
                    'remote_item_id' => $data['remote_item_id'],
                    'serial_number' => $data['serial_number'],
                    'integration_uuid' => $data['integration_uuid'],
                    'remote_system' => $remoteSystem,
                ]);
            } else {
                $mapping->update([
                    'remote_item_id' => $data['remote_item_id'],
                    'integration_uuid' => $data['integration_uuid'],
                ]);
            }
        }

        return response()->json([
            'message' => 'Mapping berhasil disinkronkan.',
            'item_type' => $data['item_type'],
            'integration_uuid' => $mapping->integration_uuid,
        ], 200);
    }

    public function catalog(Request $request): JsonResponse
    {
        $partner = $request->attributes->get('integration_partner');
        $remoteSystem = $partner?->system_code ?? 'rental';
        $accessories = RentalAccessoryMapping::with('accessory')
            ->where('remote_system', $remoteSystem)
            ->get()
            ->filter(fn ($mapping) => $mapping->accessory && (int) $mapping->accessory->stok > 0)
            ->map(fn ($mapping) => [
                'item_type' => 'accessory',
                'remote_item_id' => (int) $mapping->accessories_id,
                'integration_uuid' => $mapping->integration_uuid,
                'name' => $mapping->accessory->name,
                'divisi_id' => (int) $mapping->accessory->divisi_id,
                'quantity' => (int) $mapping->accessory->stok,
            ])->values();

        $items = Item::query()
            ->where('is_external', false)
            ->where('status', 0)
            ->whereNotNull('no_seri')
            ->get()
            ->filter(fn ($item) => $item->no_seri !== '' && ItemIn::where('no_seri', $item->no_seri)
                ->where('divisi_id', $item->divisi_id)->where('is_external', false)->exists()
                && !RentalIntegrationTransfer::whereIn('status', ['pending', 'approved', 'preparing', 'shipped'])
                    ->whereHas('lines', fn ($query) => $query->where('item_type', 'item')->where('serial_number', $item->no_seri))->exists())
            ->map(fn ($item) => [
                'item_type' => 'item',
                'remote_item_id' => (int) $item->id,
                'name' => $item->name,
                'category_name' => $item->cat?->name,
                'divisi_id' => (int) $item->divisi_id,
                'serial_number' => $item->no_seri,
                'quantity' => 1,
            ])->values();

        $partner = $request->attributes->get('integration_partner');
        if ($partner) {
            if (!$partner->allows('request_accessories')) {
                $accessories = collect();
            }
            if (!$partner->allows('request_items')) {
                $items = collect();
            }
        }

        return response()->json([
            'system' => 'penjualan',
            'generated_at' => now()->toISOString(),
            'divisions' => Divisi::query()->orderBy('name')->get(['id', 'name'])->map(fn ($division) => [
                'id' => (int) $division->id,
                'name' => $division->name,
            ])->values(),
            'accessories' => $accessories,
            'items' => $items,
            // Full catalog is exposed for human-friendly mapping; stock availability is intentionally omitted.
            'mapping_accessories' => ($partner && !$partner->allows('request_accessories') ? collect() : Accessories::query()
                ->orderBy('name')->get(['id', 'name', 'code_acces', 'divisi_id'])->map(fn ($accessory) => [
                    'remote_item_id' => (int) $accessory->id,
                    'name' => $accessory->name,
                    'code' => $accessory->code_acces,
                    'division_id' => (int) $accessory->divisi_id,
                ])->values()),
        ]);
    }

    public function storeTransfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transfer_uuid' => ['required', 'string', 'max:36', 'regex:/^(?:[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}|REQ-[A-F0-9]{16})$/'],
            'requester_system' => ['required', Rule::in([$request->attributes->get('integration_partner')?->system_code ?? 'rentaladhijasa'])],
            'provider_system' => ['required', Rule::in(['penjualan'])],
            'source_division_id' => ['nullable', 'integer', 'min:1', 'exists:divisis,id'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.item_type' => ['required', Rule::in(['accessory', 'item'])],
            'lines.*.remote_item_id' => ['required', 'integer', 'min:1'],
            'lines.*.integration_uuid' => ['nullable', 'uuid'],
            'lines.*.name' => ['required', 'string', 'max:255'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:120'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $mapped = [];
        $divisionIds = [];
        $partner = $request->attributes->get('integration_partner');
        foreach ($data['lines'] as $index => $line) {
            if ($partner) {
                $permission = $line['item_type'] === 'accessory' ? 'request_accessories' : 'request_items';
                abort_unless($partner->allows($permission), 403, 'Aplikasi tidak memiliki izin meminta jenis barang ini.');
            }
            if ($line['item_type'] === 'accessory') {
                $mapping = RentalAccessoryMapping::where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_system', $data['requester_system'])
                    ->where('accessories_id', $line['remote_item_id'])
                    ->first();

                if (!$mapping) {
                    return response()->json(['message' => 'Mapping Accessories tidak ditemukan.', 'line' => $index], 422);
                }

                $accessory = Accessories::whereKey($mapping->accessories_id)->first();
                if (!$accessory) {
                    return response()->json(['message' => 'Accessories lokal tidak ditemukan.', 'line' => $index], 422);
                }

                $divisionIds[] = (int) $accessory->divisi_id;
                $line['accessories_id'] = $accessory->id;
                $line['item_id'] = null;
            } else {
                if (empty($line['serial_number']) || (int) $line['quantity'] !== 1) {
                    return response()->json(['message' => 'Setiap Item wajib memiliki nomor seri dan quantity satu.', 'line' => $index], 422);
                }

                $item = Item::whereKey($line['remote_item_id'])
                    ->where('no_seri', $line['serial_number'])
                    ->lockForUpdate()
                    ->first();
                $itemIn = ItemIn::where('no_seri', $line['serial_number'])
                    ->where('divisi_id', $item?->divisi_id)->lockForUpdate()->first();
                $reserved = RentalIntegrationTransfer::whereIn('status', ['pending', 'approved', 'preparing', 'shipped'])
                    ->whereHas('lines', fn ($query) => $query->where('item_type', 'item')
                        ->where('serial_number', $line['serial_number']))
                    ->exists();
                if ($reserved) {
                    return response()->json([
                        'message' => 'Item nomor seri '.$line['serial_number'].' sudah berada dalam permintaan transfer aktif.',
                        'line' => $index,
                    ], 409);
                }

                if (!$item || $item->is_external || (int) $item->status !== 0 || !$itemIn || $itemIn->is_external) {
                    return response()->json(['message' => 'Mapping Item tidak ditemukan, nomor seri tidak cocok, atau Item sedang tidak tersedia.', 'line' => $index], 422);
                }

                $divisionIds[] = (int) $item->divisi_id;
                $line['item_id'] = $item->id;
                $line['accessories_id'] = null;
            }

            $mapped[] = $line;
        }

        $divisionIds = array_values(array_unique($divisionIds));
        if (count($divisionIds) !== 1 || (!empty($data['source_division_id']) && $divisionIds[0] !== (int) $data['source_division_id'])) {
            return response()->json(['message' => 'Semua barang harus berasal dari divisi PenjualanApp yang dipilih.'], 422);
        }
        $sourceDivisionId = (int) ($data['source_division_id'] ?? $divisionIds[0]);

        $requestHashPayload = [
            'requester_system' => $data['requester_system'],
            'provider_system' => $data['provider_system'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'lines' => $data['lines'],
        ];
        if (!empty($data['source_division_id'])) {
            $requestHashPayload['source_division_id'] = (int) $data['source_division_id'];
            $requestHashPayload = [
                'requester_system' => $requestHashPayload['requester_system'],
                'provider_system' => $requestHashPayload['provider_system'],
                'source_division_id' => $requestHashPayload['source_division_id'],
                'reference' => $requestHashPayload['reference'],
                'notes' => $requestHashPayload['notes'],
                'lines' => $requestHashPayload['lines'],
            ];
        }
        $requestHash = hash('sha256', json_encode(
            $requestHashPayload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));

        try {
            $transfer = DB::transaction(function () use ($data, $mapped, $requestHash, $sourceDivisionId) {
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
                    'requester_system' => $data['requester_system'],
                    'provider_system' => 'penjualan',
                    'status' => 'pending',
                    'source_division_id' => $sourceDivisionId,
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
            'status' => ['required', Rule::in(['approved', 'rejected', 'preparing', 'shipped', 'received', 'return_requested', 'return_accepted', 'returned', 'cancelled'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $partner = $request->attributes->get('integration_partner');
        $partnerCode = $partner?->system_code;
        $transfer = DB::transaction(function () use ($data, $uuid, $partnerCode) {
            $transfer = RentalIntegrationTransfer::with('lines')->where('transfer_uuid', $uuid)->lockForUpdate()->firstOrFail();
            $expectedPartner = $transfer->direction === 'outgoing' ? $transfer->provider_system : $transfer->requester_system;
            if ($expectedPartner === 'rental') $expectedPartner = 'rentaladhijasa';
            abort_unless($partnerCode ? $expectedPartner === $partnerCode : $expectedPartner === 'rentaladhijasa', 403, 'Partner tidak memiliki akses untuk memperbarui transfer ini.');

            if ($transfer->status === $data['status']) {
                return $transfer;
            }

            $transitions = $transfer->direction === 'outgoing'
                ? [
                    'pending' => ['approved', 'shipped', 'rejected', 'cancelled'],
                    'approved' => ['preparing', 'shipped', 'cancelled'],
                    'preparing' => ['shipped', 'cancelled'],
                    'return_requested' => ['return_accepted'],
                ]
                : [
                    'shipped' => ['received'],
                    'received' => ['return_requested'],
                    'return_requested' => ['return_accepted'],
                ];

            abort_unless(in_array($data['status'], $transitions[$transfer->status] ?? [], true), 422, 'Transisi status transfer tidak valid.');



            if ($transfer->direction === 'outgoing' && $data['status'] === 'return_accepted') {
                abort_if($transfer->stock_returned_at, 409, 'Stok retur sudah pernah diproses.');
                foreach ($transfer->lines as $line) {
                    if ($line->item_type === 'accessory') {
                        $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                        abort_if((int) $accessory->stok < (int) $line->quantity, 422, 'Stok '.$accessory->name.' tidak cukup untuk retur.');
                        $accessory->decrement('stok', (int) $line->quantity);
                    } else {
                        $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->firstOrFail();
                        abort_unless((int) $itemIn->divisi_id === (int) $transfer->destination_division_id && !$itemIn->is_external, 422, 'Item tidak berada pada divisi penerima.');
                        $itemIn->update(['is_external' => true]);
                        Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail()->update(['is_external' => true]);
                    }
                }
                $transfer->stock_returned_at = now();
            }

            $transfer->status = $data['status'];
            if (in_array($data['status'], ['approved', 'shipped'], true)) $transfer->approved_at = now();
            if ($data['status'] === 'shipped') $transfer->shipped_at = now();
            if ($data['status'] === 'received') $transfer->received_at = now();
            if ($data['status'] === 'return_accepted') $transfer->returned_at = now();
            if (array_key_exists('reference', $data)) $transfer->reference = $data['reference'];
            if (array_key_exists('notes', $data)) $transfer->notes = $data['notes'];
            $transfer->save();

            return $transfer->fresh();
        }, 3);

        return response()->json([
            'transfer_uuid' => $transfer->transfer_uuid,
            'status' => $transfer->status,
        ]);
    }
}
