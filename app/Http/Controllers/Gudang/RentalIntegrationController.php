<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\Divisi;
use App\Models\Item;
use App\Models\ItemIn;
use App\Models\RentalAccessoryMapping;
use App\Models\RentalIntegrationTransfer;
use App\Models\RentalItemMapping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RentalIntegrationController extends Controller
{
    public function index()
    {
        $divisionId = auth()->user()->divisi_id;
        $transfers = RentalIntegrationTransfer::with('lines')
            ->where(function ($query) use ($divisionId) {
                $query->where('source_division_id', $divisionId)
                    ->orWhere('destination_division_id', $divisionId);
            })
            ->latest()->paginate(20);
        return view('gudang.rental-integration.index', compact('transfers'));
    }

    public function mappings()
    {
        return view('gudang.rental-integration.mappings', [
            'accessories' => Accessories::where('divisi_id', auth()->user()->divisi_id)->orderBy('name')->get(),
            'items' => Item::where('divisi_id', auth()->user()->divisi_id)->orderBy('name')->get(),
            'accessoryMappings' => RentalAccessoryMapping::with('accessory')->whereHas('accessory', function ($query) {
                $query->where('divisi_id', auth()->user()->divisi_id);
            })->where('remote_system', 'rental')->latest()->get(),
            'itemMappings' => RentalItemMapping::with('item')->whereHas('item', function ($query) {
                $query->where('divisi_id', auth()->user()->divisi_id);
            })->where('remote_system', 'rental')->latest()->get(),
        ]);
    }

    public function storeAccessoryMapping(Request $request)
    {
        $data = $request->validate([
            'accessories_id' => ['required', 'integer', Rule::exists('accessories', 'id')->where('divisi_id', auth()->user()->divisi_id), Rule::unique('rental_accessory_mappings', 'accessories_id')->where('remote_system', 'rental')],
            'integration_uuid' => ['required', 'uuid', 'unique:rental_accessory_mappings,integration_uuid'],
        ]);

        if (RentalItemMapping::where('integration_uuid', $data['integration_uuid'])->exists()) {
            return back()->withInput()->withErrors(['integration_uuid' => 'UUID sudah digunakan untuk mapping Item.']);
        }

        RentalAccessoryMapping::create([
            'accessories_id' => $data['accessories_id'],
            'integration_uuid' => $data['integration_uuid'],
            'remote_system' => 'rental',
        ]);

        return back()->with('success', 'Mapping Accessories tersimpan.');
    }

    public function storeItemMapping(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('divisi_id', auth()->user()->divisi_id), Rule::unique('rental_item_mappings', 'item_id')->where('remote_system', 'rental')],
            'integration_uuid' => ['required', 'uuid', 'unique:rental_item_mappings,integration_uuid'],
        ]);

        if (RentalAccessoryMapping::where('integration_uuid', $data['integration_uuid'])->exists()) {
            return back()->withInput()->withErrors(['integration_uuid' => 'UUID sudah digunakan untuk mapping Accessories.']);
        }

        $item = Item::findOrFail($data['item_id']);
        RentalItemMapping::create([
            'item_id' => $item->id,
            'serial_number' => $item->no_seri,
            'integration_uuid' => $data['integration_uuid'],
            'remote_system' => 'rental',
        ]);

        return back()->with('success', 'Mapping Item tersimpan. UUID harus sama dengan mapping di RentalAdhijasa.');
    }

    public function destroyAccessoryMapping(RentalAccessoryMapping $mapping)
    {
        abort_unless($mapping->remote_system === 'rental', 404);
        abort_unless((int) $mapping->accessory?->divisi_id === (int) auth()->user()->divisi_id, 403);
        $mapping->delete();
        return back()->with('success', 'Mapping Accessories dihapus.');
    }

    public function destroyItemMapping(RentalItemMapping $mapping)
    {
        abort_unless($mapping->remote_system === 'rental', 404);
        abort_unless((int) $mapping->item?->divisi_id === (int) auth()->user()->divisi_id, 403);
        $mapping->delete();
        return back()->with('success', 'Mapping Item dihapus.');
    }

    public function create()
    {
        $division = Divisi::whereKey(auth()->user()->divisi_id)->firstOrFail();
        return view('gudang.rental-integration.create', [
            'division' => $division,
            'accessoryMappings' => RentalAccessoryMapping::with('accessory')
                ->where('remote_system', 'rental')
                ->whereHas('accessory', fn ($q) => $q->where('divisi_id', $division->id))
                ->get(),
            'itemMappings' => RentalItemMapping::with('item')
                ->where('remote_system', 'rental')
                ->whereHas('item', fn ($q) => $q->where('divisi_id', $division->id))
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'accessories' => ['nullable', 'array'],
            'accessories.*.mapping_id' => ['required', 'integer', 'exists:rental_accessory_mappings,id'],
            'accessories.*.quantity' => ['required', 'integer', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'distinct', 'exists:rental_item_mappings,id'],
        ]);

        $accessoryRows = collect($data['accessories'] ?? [])->filter(fn ($row) => (int) $row['quantity'] > 0);
        $itemRows = collect($data['items'] ?? []);
        abort_if($accessoryRows->isEmpty() && $itemRows->isEmpty(), 422, 'Pilih minimal satu Accessories atau Item.');

        $transfer = DB::transaction(function () use ($data, $accessoryRows, $itemRows) {
            $divisionId = auth()->user()->divisi_id;
            $transfer = RentalIntegrationTransfer::create([
                'transfer_uuid' => (string) Str::uuid(),
                'direction' => 'outgoing',
                'requester_system' => 'penjualan',
                'provider_system' => 'rental',
                'status' => 'pending',
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'source_division_id' => $divisionId,
                'destination_division_id' => $divisionId,
                'requested_by' => auth()->id(),
            ]);

            foreach ($accessoryRows as $row) {
                $mapping = RentalAccessoryMapping::with('accessory')->whereKey($row['mapping_id'])
                    ->where('remote_system', 'rental')->firstOrFail();
                abort_unless((int) $mapping->accessory->divisi_id === (int) $divisionId, 403);
                $transfer->lines()->create([
                    'item_type' => 'accessory',
                    'remote_item_id' => $mapping->accessories_id,
                    'integration_uuid' => $mapping->integration_uuid,
                    'accessories_id' => $mapping->accessories_id,
                    'name' => $mapping->accessory->name,
                    'quantity' => (int) $row['quantity'],
                ]);
            }

            foreach ($itemRows as $mappingId) {
                $mapping = RentalItemMapping::with('item')->whereKey($mappingId)
                    ->where('remote_system', 'rental')->firstOrFail();
                abort_unless((int) $mapping->item->divisi_id === (int) $divisionId, 403);
                $transfer->lines()->create([
                    'item_type' => 'item',
                    'remote_item_id' => $mapping->item_id,
                    'integration_uuid' => $mapping->integration_uuid,
                    'item_id' => $mapping->item_id,
                    'name' => $mapping->item->name,
                    'serial_number' => $mapping->serial_number,
                    'quantity' => 1,
                ]);
            }

            return $transfer->load('lines');
        });

        $this->sendTransferRequest($transfer);

        return redirect()->route('gudang.rental-integration.index')
            ->with('success', 'Permintaan transfer tersimpan. Status sinkronisasi dapat dilihat pada daftar transfer.');
    }

    public function retrySync(RentalIntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'outgoing', 404);
        abort_unless((int) $transfer->requested_by === (int) auth()->id()
            || (int) $transfer->source_division_id === (int) auth()->user()->divisi_id, 403);
        if (in_array($transfer->status, ['pending', 'sync_pending'], true) && data_get($transfer->metadata, 'sync_error')) {
            $this->sendTransferRequest($transfer->load('lines'));
        } elseif (data_get($transfer->metadata, 'status_sync_error')) {
            $this->syncRentalStatus($transfer, $transfer->status);
        } else {
            abort(409, 'Tidak ada sinkronisasi yang perlu diulang.');
        }

        return back()->with('success', 'Percobaan sinkronisasi ulang selesai. Periksa status dan pesan sinkronisasi.');
    }

    public function approve(RentalIntegrationTransfer $transfer)
    {
        $this->authorizeIncomingProvider($transfer);
        DB::transaction(function () use ($transfer) {
            $locked = RentalIntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409, 'Transfer sudah diproses.');
            $locked->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        });
        $this->syncRentalStatus($transfer->fresh(), 'approved');
        return back()->with('success', 'Permintaan dari Rental disetujui.');
    }

    public function reject(Request $request, RentalIntegrationTransfer $transfer)
    {
        $this->authorizeIncomingProvider($transfer);
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($transfer, $request) {
            $locked = RentalIntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409);
            $metadata = $locked->metadata ?? [];
            $metadata['rejection_reason'] = $request->reason;
            $locked->update(['status' => 'rejected', 'metadata' => $metadata]);
        });
        $this->syncRentalStatus($transfer->fresh(), 'rejected');
        return back()->with('success', 'Permintaan dari Rental ditolak.');
    }

    public function prepare(RentalIntegrationTransfer $transfer)
    {
        $this->authorizeIncomingProvider($transfer);
        $this->changeIncomingStatus($transfer, 'approved', 'preparing');
        $this->syncRentalStatus($transfer->fresh(), 'preparing');
        return back()->with('success', 'Persiapan barang dicatat.');
    }

    public function ship(RentalIntegrationTransfer $transfer)
    {
        $this->authorizeIncomingProvider($transfer);
        DB::transaction(function () use ($transfer) {
            $locked = RentalIntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['approved', 'preparing'], true), 409, 'Status transfer tidak valid.');
            abort_if($locked->stock_moved_at, 409, 'Stok transfer ini sudah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    abort_unless((int) $accessory->divisi_id === (int) $locked->source_division_id, 403);
                    abort_if((int) $accessory->stok < (int) $line->quantity, 422, 'Stok '.$accessory->name.' tidak mencukupi.');
                    $accessory->decrement('stok', (int) $line->quantity);
                } else {
                    $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                    $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->firstOrFail();
                    abort_unless((int) $item->divisi_id === (int) $locked->source_division_id, 403);
                    abort_unless((int) $item->status === 0 && !$item->is_external, 422, 'Item '.$line->serial_number.' tidak tersedia.');
                    abort_unless((int) $itemIn->divisi_id === (int) $locked->source_division_id && !$itemIn->is_external && !$item->is_external, 422, 'Item '.$line->serial_number.' tidak tersedia di divisi ini.');
                    $itemIn->update(['is_external' => true]);
                    $item->update(['is_external' => true]);
                }
            }

            $locked->update(['status' => 'shipped', 'shipped_at' => now(), 'stock_moved_at' => now()]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'shipped');
        return back()->with('success', 'Barang berhasil dikirim dan stok PenjualanApp diperbarui.');
    }

    public function receive(RentalIntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'outgoing', 404);
        abort_unless((int) $transfer->destination_division_id === (int) auth()->user()->divisi_id, 403);
        DB::transaction(function () use ($transfer) {
            $locked = RentalIntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'shipped', 409, 'Barang belum dikirim oleh Rental.');
            abort_if($locked->stock_moved_at, 409, 'Penerimaan stok sudah pernah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    $accessory->increment('stok', (int) $line->quantity);
                } else {
                    $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                    $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->first();
                    if (!$itemIn) {
                        $itemIn = ItemIn::create([
                            'itemcategory_id' => $item->itemcategory_id,
                            'divisi_id' => $locked->destination_division_id,
                            'name' => $item->name,
                            'no_seri' => $item->no_seri,
                            'is_external' => false,
                        ]);
                    } else {
                        $itemIn->update(['divisi_id' => $locked->destination_division_id, 'is_external' => false]);
                    }
                    $item->update(['divisi_id' => $locked->destination_division_id, 'is_external' => false]);
                }
            }

            $locked->update([
                'status' => 'received',
                'received_by' => auth()->id(),
                'received_at' => now(),
                'stock_moved_at' => now(),
            ]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'received');
        return back()->with('success', 'Penerimaan dikonfirmasi dan stok PenjualanApp diperbarui.');
    }

    public function returnTransfer(RentalIntegrationTransfer $transfer)
    {
        abort_unless($transfer->direction === 'outgoing', 404);
        abort_unless((int) $transfer->destination_division_id === (int) auth()->user()->divisi_id, 403);
        DB::transaction(function () use ($transfer) {
            $locked = RentalIntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'received', 409, 'Transfer belum diterima.');
            abort_if(data_get($locked->metadata, 'status_sync_error'), 409, 'Status penerimaan belum tersinkron ke RentalAdhijasa. Sinkronkan ulang sebelum retur.');
            abort_if($locked->stock_returned_at, 409, 'Retur stok sudah pernah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    abort_if((int) $accessory->stok < (int) $line->quantity, 422, 'Stok '.$accessory->name.' tidak cukup untuk retur.');
                    $accessory->decrement('stok', (int) $line->quantity);
                } else {
                    $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->firstOrFail();
                    abort_unless((int) $itemIn->divisi_id === (int) $locked->destination_division_id && !$itemIn->is_external, 422, 'Item tidak berada di divisi penerima atau sudah berada di luar sistem.');
                    $itemIn->update(['is_external' => true]);
                    Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail()->update(['is_external' => true]);
                }
            }

            $locked->update(['status' => 'returned', 'returned_at' => now(), 'stock_returned_at' => now()]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'returned');
        return back()->with('success', 'Retur ke Rental dicatat dan stok lokal diperbarui.');
    }

    private function authorizeIncomingProvider(RentalIntegrationTransfer $transfer): void
    {
        abort_unless($transfer->direction === 'incoming', 404);
        abort_unless((int) $transfer->source_division_id === (int) auth()->user()->divisi_id, 403);
    }

    private function changeIncomingStatus(RentalIntegrationTransfer $transfer, string $from, string $to): void
    {
        DB::transaction(function () use ($transfer, $from, $to) {
            $locked = RentalIntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === $from, 409, 'Status transfer sudah berubah.');
            $locked->update(['status' => $to]);
        });
    }

    private function sendTransferRequest(RentalIntegrationTransfer $transfer): void
    {
        $baseUrl = rtrim((string) config('services.rental_integration.rental_url'), '/');
        $secret = (string) config('services.rental_integration.shared_secret');
        if ($baseUrl === '' || $secret === '') {
            $this->mergeMetadata($transfer, ['sync_error' => 'ADHIJASA_RENTAL_URL atau STOCK_INTEGRATION_SHARED_SECRET belum diatur.']);
            return;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $secret])->timeout(20)
                ->post($baseUrl.'/api/integration/v1/transfers', [
                    'transfer_uuid' => $transfer->transfer_uuid,
                    'requester_system' => 'penjualan',
                    'provider_system' => 'rental',
                    'reference' => $transfer->reference,
                    'notes' => $transfer->notes,
                    'lines' => $transfer->lines->map(fn ($line) => [
                        'item_type' => $line->item_type,
                        'remote_item_id' => $line->remote_item_id,
                        'integration_uuid' => $line->integration_uuid,
                        'name' => $line->name,
                        'serial_number' => $line->serial_number,
                        'quantity' => $line->quantity,
                    ])->values()->all(),
                ]);

            if (!$response->successful()) {
                $this->mergeMetadata($transfer, ['sync_error' => 'HTTP '.$response->status().': '.substr($response->body(), 0, 500)]);
                return;
            }

            $this->mergeMetadata($transfer, ['last_sync' => now()->toISOString(), 'sync_error' => null]);
        } catch (\Throwable $exception) {
            report($exception);
            $this->mergeMetadata($transfer, ['sync_error' => 'PenjualanApp tidak dapat menghubungi RentalAdhijasa.']);
        }
    }

    private function syncRentalStatus(RentalIntegrationTransfer $transfer, string $status): void
    {
        $baseUrl = rtrim((string) config('services.rental_integration.rental_url'), '/');
        $secret = (string) config('services.rental_integration.shared_secret');
        if ($baseUrl === '' || $secret === '') {
            $this->mergeMetadata($transfer, ['status_sync_error' => 'Konfigurasi URL atau shared secret belum lengkap.']);
            return;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $secret])->timeout(20)
                ->patch($baseUrl.'/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', ['status' => $status]);
            if (!$response->successful()) {
                $this->mergeMetadata($transfer, ['status_sync_error' => 'HTTP '.$response->status().': '.substr($response->body(), 0, 500)]);
            } else {
                $this->mergeMetadata($transfer, ['status_sync_error' => null, 'last_status_sync' => now()->toISOString()]);
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->mergeMetadata($transfer, ['status_sync_error' => 'Status belum tersinkron ke RentalAdhijasa.']);
        }
    }

    private function mergeMetadata(RentalIntegrationTransfer $transfer, array $values): void
    {
        $transfer->update(['metadata' => array_merge($transfer->metadata ?? [], $values)]);
    }
}
