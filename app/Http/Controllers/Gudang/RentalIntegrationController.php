<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\Divisi;
use App\Models\Item;
use App\Models\ItemIn;
use App\Models\ItemCategory;
use App\Models\IntegrationPartner;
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
        return redirect()->route('gudang.rental-integration.incoming');
    }

    public function incoming()
    {
        return $this->transferPage('incoming');
    }

    public function outgoing()
    {
        return $this->transferPage('outgoing');
    }

    private function transferPage(string $direction)
    {
        abort_unless(in_array($direction, ['incoming', 'outgoing'], true), 404);
        $divisionId = auth()->user()->divisi_id;
        $transfers = RentalIntegrationTransfer::with('lines')
            ->where('direction', $direction)
            ->where(function ($query) use ($divisionId) {
                $query->where('source_division_id', $divisionId)
                    ->orWhere('destination_division_id', $divisionId);
            })
            ->latest()->get();

        $partners = IntegrationPartner::query()->get()->keyBy('system_code');
        return view('gudang.rental-integration.index', compact('transfers', 'direction', 'partners'));
    }

    public function mappings(Request $request)
    {
        $partners = IntegrationPartner::query()->where('is_active', true)
            ->whereIn('system_code', ['rentaladhijasa', 'rentaldhyas', 'rentaldnd'])->orderBy('name')->get();
        if (!$partners->contains('system_code', 'rentaladhijasa') && config('services.rental_integration.rental_url')) {
            $partners->push(new IntegrationPartner(['system_code' => 'rentaladhijasa', 'name' => 'RentalAdhijasa']));
        }
        $selectedTarget = (string) $request->query('target_system', 'rentaladhijasa');
        $remoteAccessories = [];
        $catalogError = null;
        $selectedPartner = IntegrationPartner::where('system_code', $selectedTarget)->where('is_active', true)->first();
        $connection = $this->rentalConnection($selectedTarget);

        if (!$partners->contains('system_code', $selectedTarget) && !($selectedTarget === 'rentaladhijasa' && $connection['base_url'] !== '')) {
            $catalogError = 'Aplikasi tujuan belum terdaftar atau belum aktif.';
        } elseif ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $catalogError = 'Konfigurasi koneksi aplikasi tujuan belum lengkap.';
        } else {
            try {
                $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                    ->timeout(15)->get($connection['base_url'].'/api/integration/v1/catalog');
                if ($response->successful() && $response->json('system') === 'rental') {
                    $remoteAccessories = $selectedPartner && !$selectedPartner->allows('provide_accessories')
                        ? [] : $response->json('mapping_accessories', []);
                } else {
                    $catalogError = 'Katalog '.$selectedTarget.' gagal dimuat (HTTP '.$response->status().').';
                }
            } catch (\Throwable $exception) {
                report($exception);
                $catalogError = 'Aplikasi tujuan tidak dapat dihubungi. Periksa koneksi API.';
            }
        }

        return view('gudang.rental-integration.mappings', [
            'partners' => $partners,
            'selectedTarget' => $selectedTarget,
            'accessories' => Accessories::where('divisi_id', auth()->user()->divisi_id)->orderBy('name')->get(),
            'remoteAccessories' => $remoteAccessories,
            'catalogError' => $catalogError,
            'accessoryMappings' => RentalAccessoryMapping::with('accessory')->whereHas('accessory', function ($query) {
                $query->where('divisi_id', auth()->user()->divisi_id);
            })->where('remote_system', $selectedTarget)->latest()->get(),
            'itemMappings' => RentalItemMapping::with('item')->whereHas('item', function ($query) {
                $query->where('divisi_id', auth()->user()->divisi_id);
            })->where('remote_system', $selectedTarget)->latest()->get(),
        ]);
    }

    public function storeAccessoryMapping(Request $request)
    {
        $allowedTargets = IntegrationPartner::where('is_active', true)->whereIn('system_code', ['rentaladhijasa', 'rentaldhyas', 'rentaldnd'])->pluck('system_code')->all();
        if (!in_array('rentaladhijasa', $allowedTargets, true) && config('services.rental_integration.rental_url')) $allowedTargets[] = 'rentaladhijasa';
        $data = $request->validate([
            'target_system' => ['required', Rule::in($allowedTargets)],
            'accessories_id' => ['required', 'integer', Rule::exists('accessories', 'id')->where('divisi_id', auth()->user()->divisi_id)],
            'remote_accessories_id' => ['required', 'integer', 'min:1'],
        ]);
        $target = $data['target_system'];
        $partner = IntegrationPartner::where('system_code', $target)->where('is_active', true)->first();
        abort_unless($partner && $partner->allows('provide_accessories'), 403, 'Partner belum diizinkan menyediakan Accessories.');
        $existing = RentalAccessoryMapping::where('remote_system', $target)->where('accessories_id', $data['accessories_id'])->first();
        $remoteUsed = RentalAccessoryMapping::where('remote_system', $target)->where('remote_accessories_id', $data['remote_accessories_id'])
            ->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists();
        if ($remoteUsed) return back()->withInput()->withErrors(['remote_accessories_id' => 'ID Accessories aplikasi tujuan sudah dipakai mapping lain.']);

        $uuid = $existing?->integration_uuid ?? (string) Str::uuid();
        $syncError = $this->syncMappingToRental([
            'item_type' => 'accessory', 'integration_uuid' => $uuid,
            'local_item_id' => $data['remote_accessories_id'], 'remote_item_id' => $data['accessories_id'],
        ], $target);
        if ($syncError) return back()->withInput()->withErrors(['mapping' => $syncError]);

        if ($existing) $existing->update(['remote_accessories_id' => $data['remote_accessories_id']]);
        else RentalAccessoryMapping::create([
            'accessories_id' => $data['accessories_id'], 'remote_accessories_id' => $data['remote_accessories_id'],
            'integration_uuid' => $uuid, 'remote_system' => $target,
        ]);

        return redirect()->route('gudang.rental-integration.mappings', ['target_system' => $target])
            ->with('success', 'Mapping Accessories tersimpan dan tersinkron ke '.$target.'.');
    }

    public function storeItemMapping(Request $request)
    {
        $allowedTargets = IntegrationPartner::where('is_active', true)->whereIn('system_code', ['rentaladhijasa', 'rentaldhyas', 'rentaldnd'])->pluck('system_code')->all();
        if (!in_array('rentaladhijasa', $allowedTargets, true) && config('services.rental_integration.rental_url')) $allowedTargets[] = 'rentaladhijasa';
        $data = $request->validate([
            'target_system' => ['required', Rule::in($allowedTargets)],
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('divisi_id', auth()->user()->divisi_id)],
            'remote_item_id' => ['required', 'integer', 'min:1'],
        ]);
        $target = $data['target_system'];
        $partner = IntegrationPartner::where('system_code', $target)->where('is_active', true)->first();
        abort_unless($partner && $partner->allows('provide_items'), 403, 'Partner belum diizinkan menyediakan Item.');
        $item = Item::findOrFail($data['item_id']);
        $existing = RentalItemMapping::where('remote_system', $target)->where('item_id', $item->id)->first();
        $remoteUsed = RentalItemMapping::where('remote_system', $target)->where('remote_item_id', $data['remote_item_id'])
            ->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists();
        if ($remoteUsed) return back()->withInput()->withErrors(['remote_item_id' => 'ID Item aplikasi tujuan sudah dipakai mapping lain.']);

        $uuid = $existing?->integration_uuid ?? (string) Str::uuid();
        $syncError = $this->syncMappingToRental([
            'item_type' => 'item', 'integration_uuid' => $uuid,
            'local_item_id' => $data['remote_item_id'], 'remote_item_id' => $item->id,
            'serial_number' => $item->no_seri,
        ], $target);
        if ($syncError) return back()->withInput()->withErrors(['mapping' => $syncError]);

        if ($existing) $existing->update(['remote_item_id' => $data['remote_item_id'], 'serial_number' => $item->no_seri]);
        else RentalItemMapping::create([
            'item_id' => $item->id, 'remote_item_id' => $data['remote_item_id'], 'serial_number' => $item->no_seri,
            'integration_uuid' => $uuid, 'remote_system' => $target,
        ]);

        return redirect()->route('gudang.rental-integration.mappings', ['target_system' => $target])
            ->with('success', 'Mapping Item tersimpan dan tersinkron ke '.$target.'.');
    }

    private function syncMappingToRental(array $mapping, string $targetSystem): ?string
    {
        $connection = $this->rentalConnection($targetSystem);
        if ($connection['base_url'] === '' || $connection['api_key'] === '') {
            return 'URL API atau API Key '.$targetSystem.' belum dikonfigurasi. Mapping tidak disimpan.';
        }
        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                ->timeout(15)->post($connection['base_url'].'/api/integration/v1/mappings', $mapping);
            if (!$response->successful()) {
                return 'Sinkronisasi mapping ke '.$targetSystem.' gagal (HTTP '.$response->status().'): '.substr((string) $response->json('message', $response->body()), 0, 300);
            }
            return null;
        } catch (\Throwable $exception) {
            report($exception);
            return $targetSystem.' tidak dapat dihubungi. Mapping tidak disimpan di PenjualanApp.';
        }
    }

    public function destroyAccessoryMapping(RentalAccessoryMapping $mapping)
    {
        abort_unless(in_array($mapping->remote_system, ['rentaladhijasa', 'rentaldhyas', 'rentaldnd', 'rental'], true), 404);
        abort_unless((int) $mapping->accessory?->divisi_id === (int) auth()->user()->divisi_id, 403);
        $mapping->delete();
        return back()->with('success', 'Mapping Accessories dihapus.');
    }

    public function destroyItemMapping(RentalItemMapping $mapping)
    {
        abort_unless(in_array($mapping->remote_system, ['rentaladhijasa', 'rentaldhyas', 'rentaldnd', 'rental'], true), 404);
        abort_unless((int) $mapping->item?->divisi_id === (int) auth()->user()->divisi_id, 403);
        $mapping->delete();
        return back()->with('success', 'Mapping Item dihapus.');
    }

    public function create(Request $request)
    {
        $partners = IntegrationPartner::query()->where('is_active', true)
            ->whereIn('system_code', ['rentaladhijasa', 'rentaldhyas', 'rentaldnd'])
            ->orderBy('name')->get();
        if (!$partners->contains('system_code', 'rentaladhijasa') && config('services.rental_integration.rental_url')) {
            $partners->push(new IntegrationPartner(['system_code' => 'rentaladhijasa', 'name' => 'RentalAdhijasa']));
        }
        $selectedTarget = (string) $request->query('target_system', old('target_system', 'rentaladhijasa'));
        $catalog = ['accessories' => [], 'items' => []];
        $catalogError = null;
        $connection = $this->rentalConnection($selectedTarget);

        if (!$partners->contains('system_code', $selectedTarget) && !($selectedTarget === 'rentaladhijasa' && $connection['base_url'] !== '')) {
            $catalogError = 'Aplikasi tujuan belum terdaftar atau belum aktif pada konfigurasi Super Admin.';
        } elseif ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $catalogError = 'URL API atau API Key aplikasi tujuan belum dikonfigurasi.';
        } else {
            try {
                $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])
                    ->timeout(15)->get($connection['base_url'].'/api/integration/v1/catalog');
                if ($response->successful() && $response->json('system') === 'rental') {
                    $catalog['accessories'] = $response->json('accessories', []);
                    $catalog['items'] = $response->json('items', []);
                    $partner = IntegrationPartner::where('system_code', $selectedTarget)->where('is_active', true)->first();
                    if ($partner && !$partner->allows('provide_accessories')) $catalog['accessories'] = [];
                    if ($partner && !$partner->allows('provide_items')) $catalog['items'] = [];
                } else {
                    $catalogError = 'Katalog '.$selectedTarget.' tidak dapat dimuat (HTTP '.$response->status().').';
                }
            } catch (\Throwable $exception) {
                report($exception);
                $catalogError = 'Aplikasi tujuan tidak dapat dihubungi. Periksa URL dan API Key integrasi.';
            }
        }

        return view('gudang.rental-integration.create', compact('catalog', 'catalogError', 'partners', 'selectedTarget'));
    }

    public function store(Request $request)
    {
        $allowedTargets = IntegrationPartner::query()->where('is_active', true)
            ->whereIn('system_code', ['rentaladhijasa', 'rentaldhyas', 'rentaldnd'])->pluck('system_code')->all();
        if (!in_array('rentaladhijasa', $allowedTargets, true) && config('services.rental_integration.rental_url')) $allowedTargets[] = 'rentaladhijasa';

        $data = $request->validate([
            'target_system' => ['required', Rule::in($allowedTargets)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.item_type' => ['required', Rule::in(['accessory', 'item'])],
            'lines.*.remote_item_id' => ['required', 'integer', 'min:1'],
            'lines.*.integration_uuid' => ['nullable', 'uuid'],
            'lines.*.name' => ['required', 'string', 'max:255'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:120'],
            'lines.*.category_name' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $targetSystem = $data['target_system'];
        $divisionId = (int) auth()->user()->divisi_id;
        $prepared = [];
        $serials = [];
        $configuredPartner = IntegrationPartner::where('system_code', $targetSystem)->where('is_active', true)->first();
        foreach ($data['lines'] as $index => $line) {
            if ($configuredPartner) {
                $permission = $line['item_type'] === 'accessory' ? 'provide_accessories' : 'provide_items';
                abort_unless($configuredPartner->allows($permission), 403, 'Partner belum diberi izin menyediakan jenis barang ini.');
            }
            if ($line['item_type'] === 'accessory') {
                $mapping = RentalAccessoryMapping::where('remote_system', $targetSystem)
                    ->where('integration_uuid', $line['integration_uuid'])
                    ->where('remote_accessories_id', $line['remote_item_id'])->first();
                $accessory = $mapping ? Accessories::whereKey($mapping->accessories_id)
                    ->where('divisi_id', $divisionId)->first() : null;
                if (!$accessory) {
                    return back()->withInput()->withErrors(['lines' => 'Mapping Accessories '.$targetSystem.' tidak valid pada baris '.($index + 1).'.']);
                }
                $line['accessories_id'] = $accessory->id;
                $line['item_id'] = null;
            } else {
                if (empty($line['serial_number']) || (int) $line['quantity'] !== 1 || in_array($line['serial_number'], $serials, true)) {
                    return back()->withInput()->withErrors(['lines' => 'Nomor seri Item wajib unik dan quantity harus satu.']);
                }
                $serials[] = $line['serial_number'];
                $line['item_id'] = null;
                $line['accessories_id'] = null;
                $line['integration_uuid'] = null;
                $line['metadata'] = ['category_name' => $line['category_name'] ?? null];
            }
            $prepared[] = $line;
        }

        $transfer = DB::transaction(function () use ($data, $prepared, $divisionId, $targetSystem) {
            $transfer = RentalIntegrationTransfer::create([
                'direction' => 'outgoing',
                'requester_system' => 'penjualan',
                'provider_system' => $targetSystem,
                'status' => 'pending',
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'source_division_id' => $divisionId,
                'destination_division_id' => $divisionId,
                'requested_by' => auth()->id(),
            ]);
            foreach ($prepared as $line) {
                $transfer->lines()->create([
                    'item_type' => $line['item_type'],
                    'remote_item_id' => $line['remote_item_id'],
                    'integration_uuid' => $line['integration_uuid'] ?? null,
                    'accessories_id' => $line['accessories_id'],
                    'item_id' => $line['item_id'],
                    'name' => $line['name'],
                    'serial_number' => $line['serial_number'] ?? null,
                    'quantity' => $line['quantity'],
                    'metadata' => $line['metadata'] ?? null,
                ]);
            }
            return $transfer->load('lines');
        });

        $this->sendTransferRequest($transfer);
        return redirect()->route('gudang.rental-integration.outgoing')
            ->with('success', 'Permintaan transfer tersimpan. Periksa status sinkronisasi ke '.$targetSystem.'.');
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
            $locked = RentalIntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409, 'Transfer sudah diproses.');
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

            $locked->update([
                'status' => 'shipped',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'shipped_at' => now(),
                'stock_moved_at' => now(),
            ]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'shipped');
        return back()->with('success', 'Permintaan disetujui. Barang langsung diproses dan stok PenjualanApp diperbarui.');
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
                    $item = Item::where('no_seri', $line->serial_number)->lockForUpdate()->first();

                    if (!$item) {
                        $categoryName = trim((string) data_get($line->metadata, 'category_name'));
                        if ($categoryName === '') {
                            $categoryName = 'Item Integrasi';
                        }

                        $category = ItemCategory::firstOrCreate(['name' => $categoryName]);

                        $item = Item::create([
                            'itemcategory_id' => $category->id,
                            'divisi_id' => $locked->destination_division_id,
                            'name' => $line->name,
                            'price' => 0,
                            'capital_price' => 0,
                            'no_seri' => $line->serial_number,
                            'status' => 0,
                            'is_external' => false,
                        ]);
                    } else {
                        $item->update([
                            'divisi_id' => $locked->destination_division_id,
                            'is_external' => false,
                        ]);
                    }

                    $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->first();
                    if (!$itemIn) {
                        ItemIn::create([
                            'itemcategory_id' => $item->itemcategory_id,
                            'divisi_id' => $locked->destination_division_id,
                            'name' => $item->name,
                            'no_seri' => $item->no_seri,
                            'is_external' => false,
                        ]);
                    } else {
                        $itemIn->update([
                            'divisi_id' => $locked->destination_division_id,
                            'is_external' => false,
                        ]);
                    }

                    $line->update(['item_id' => $item->id]);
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
            $locked = RentalIntegrationTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'received', 409, 'Transfer belum diterima.');
            abort_if(data_get($locked->metadata, 'status_sync_error'), 409, 'Status penerimaan belum tersinkron ke RentalAdhijasa.');
            abort_if($locked->stock_returned_at, 409, 'Retur sudah pernah diselesaikan.');
            $locked->update([
                'status' => 'return_requested',
                'metadata' => array_merge($locked->metadata ?? [], [
                    'return_requested_by' => auth()->id(),
                    'return_requested_at' => now()->toISOString(),
                ]),
            ]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'return_requested');
        return back()->with('success', 'Permintaan retur dikirim ke RentalAdhijasa. Stok belum diubah sampai retur dikonfirmasi.');
    }

    public function confirmReturn(RentalIntegrationTransfer $transfer)
    {
        $this->authorizeIncomingProvider($transfer);

        DB::transaction(function () use ($transfer) {
            $locked = RentalIntegrationTransfer::with('lines')->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'return_requested', 409, 'Tidak ada permintaan retur yang menunggu konfirmasi.');
            abort_if($locked->stock_returned_at, 409, 'Retur sudah pernah diproses.');

            foreach ($locked->lines as $line) {
                if ($line->item_type === 'accessory') {
                    $accessory = Accessories::whereKey($line->accessories_id)->lockForUpdate()->firstOrFail();
                    abort_unless((int) $accessory->divisi_id === (int) $locked->source_division_id, 403);
                    $accessory->increment('stok', (int) $line->quantity);
                } else {
                    $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                    $itemIn = ItemIn::where('no_seri', $line->serial_number)->lockForUpdate()->firstOrFail();
                    $itemIn->update(['divisi_id' => $locked->source_division_id, 'is_external' => false]);
                    $item->update(['divisi_id' => $locked->source_division_id, 'is_external' => false]);
                }
            }

            $locked->update([
                'status' => 'return_accepted',
                'returned_at' => now(),
                'stock_returned_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], [
                    'return_confirmed_by' => auth()->id(),
                    'return_confirmed_at' => now()->toISOString(),
                ]),
            ]);
        }, 3);

        $this->syncRentalStatus($transfer->fresh(), 'return_accepted');
        return back()->with('success', 'Retur dikonfirmasi. Stok PenjualanApp telah dipulihkan dan konfirmasi dikirim ke RentalAdhijasa.');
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
        $connection = $this->rentalConnection($transfer->provider_system);
        if ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $this->mergeMetadata($transfer, ['sync_error' => 'URL API atau API Key partner '.$transfer->provider_system.' belum dikonfigurasi.']);
            return;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])->timeout(20)
                ->post($connection['base_url'].'/api/integration/v1/transfers', [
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
                        'category_name' => data_get($line->metadata, 'category_name'),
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
            $this->mergeMetadata($transfer, ['sync_error' => 'Aplikasi tujuan '.$transfer->provider_system.' tidak dapat dihubungi.']);
        }
    }

    private function syncRentalStatus(RentalIntegrationTransfer $transfer, string $status): void
    {
        $remoteSystem = $transfer->direction === 'outgoing'
            ? (string) $transfer->provider_system
            : (string) $transfer->requester_system;
        $connection = $this->rentalConnection($remoteSystem);
        if ($connection['base_url'] === '' || $connection['api_key'] === '') {
            $this->mergeMetadata($transfer, ['status_sync_error' => 'URL API atau API Key partner '.$remoteSystem.' belum dikonfigurasi.']);
            return;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-Integration-Key' => $connection['api_key']])->timeout(20)
                ->patch($connection['base_url'].'/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', ['status' => $status]);
            if (!$response->successful()) {
                $this->mergeMetadata($transfer, ['status_sync_error' => 'HTTP '.$response->status().': '.substr($response->body(), 0, 500)]);
            } else {
                $this->mergeMetadata($transfer, ['status_sync_error' => null, 'last_status_sync' => now()->toISOString()]);
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->mergeMetadata($transfer, ['status_sync_error' => 'Status belum tersinkron ke partner '.$remoteSystem.'.']);
        }
    }

    private function rentalConnection(string $systemCode = 'rentaladhijasa'): array
    {
        if ($systemCode === 'rental') $systemCode = 'rentaladhijasa';
        $partner = IntegrationPartner::query()->where('system_code', $systemCode)->where('is_active', true)->first();
        if ($partner) {
            return [
                'base_url' => rtrim((string) $partner->base_url, '/'),
                'api_key' => (string) $partner->remote_api_key,
            ];
        }
        if ($systemCode === 'rentaladhijasa') {
            return [
                'base_url' => rtrim((string) config('services.rental_integration.rental_url'), '/'),
                'api_key' => (string) config('services.rental_integration.shared_secret'),
            ];
        }
        return ['base_url' => '', 'api_key' => ''];
    }

    private function mergeMetadata(RentalIntegrationTransfer $transfer, array $values): void
    {
        $transfer->update(['metadata' => array_merge($transfer->metadata ?? [], $values)]);
    }

    public function markNotificationsRead()
    {
        abort_unless(auth()->user()->hasRole('gudang') && auth()->user()->divisi_id, 403);

        $transfers = RentalIntegrationTransfer::query()
            ->where('direction', 'incoming')
            ->where('source_division_id', auth()->user()->divisi_id)
            ->whereIn('status', ['pending', 'return_requested'])
            ->get(['id', 'status']);

        $now = now();
        foreach ($transfers as $transfer) {
            \App\Models\RentalIntegrationNotificationRead::query()->insertOrIgnore([
                'user_id' => auth()->id(),
                'transfer_id' => $transfer->id,
                'notification_type' => $transfer->status === 'return_requested' ? 'return' : 'request',
                'read_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json(['success' => true]);
    }

}
