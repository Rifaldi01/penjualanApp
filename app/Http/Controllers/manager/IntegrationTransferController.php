<?php

namespace App\Http\Controllers\manager;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\ExternalTransfer;
use App\Models\ExternalTransferDetail;
use App\Models\ItemCategory;
use App\Models\ItemIn;
use App\Models\Divisi;
use App\Models\IntegrationOutbox;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IntegrationTransferController extends Controller
{
    public function index(): View
    {
        $transfers=ExternalTransfer::with(['sourceDivision','destinationDivision'])->latest()->paginate(20);
        return view('manager.integration-transfers.index',compact('transfers'));
    }

    public function create(): View
    {
        return view('manager.integration-transfers.form', [
            'divisions' => Divisi::orderBy('name')->get(),
            'items' => ItemIn::where('status', 0)->with('divisi')->orderBy('name')->get(),
            'accessories' => Accessories::where('stok', '>', 0)->with('divisi')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_division_id' => ['required', 'exists:divisis,id'],
            'destination_division_code' => ['required', 'string', 'max:40'],
            'items' => ['nullable', 'array'],
            'items.*' => ['required', 'distinct', 'exists:item_ins,no_seri'],
            'accessories' => ['nullable', 'array'],
            'accessories.*.code' => ['required', 'string', 'max:80'],
            'accessories.*.quantity' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_if(empty($data['items']) && collect($data['accessories'] ?? [])->sum('quantity') < 1, 422, 'Pilih minimal satu item atau accessories.');
        $source = Divisi::findOrFail($data['source_division_id']);
        $transferUuid = (string) Str::uuid();
        DB::transaction(function () use ($data, $source, $transferUuid) {
            $transfer = ExternalTransfer::create([
                'uuid' => $transferUuid,
                'external_request_id' => $transferUuid,
                'partner_code' => 'ADHIJASA_RENTAL',
                'direction' => 'outbound',
                'source_division_code' => $source->kode,
                'destination_division_code' => $data['destination_division_code'],
                'source_division_id' => $source->id,
                'destination_division_id' => null,
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'requested_by' => auth()->id(),
            ]);
            foreach ($data['items'] ?? [] as $serial) {
                $item = ItemIn::where('divisi_id', $source->id)->where('no_seri', $serial)->where('status', 0)->firstOrFail();
                $transfer->details()->create([
                    'item_type' => 'item', 'item_code' => $serial, 'item_name' => $item->name,
                    'serial_number' => $serial, 'category_name' => $item->cat?->name, 'quantity' => 1,
                ]);
            }
            foreach ($data['accessories'] ?? [] as $row) {
                $qty = (int) $row['quantity'];
                if ($qty < 1) continue;
                $accessory = Accessories::where('divisi_id', $source->id)->where('code_acces', $row['code'])->firstOrFail();
                if ((int) $accessory->stok < $qty) throw ValidationException::withMessages(['accessories' => 'Stok '.$accessory->name.' tidak mencukupi.']);
                $transfer->details()->create([
                    'item_type' => 'accessory', 'item_code' => $accessory->code_acces,
                    'item_name' => $accessory->name, 'quantity' => $qty,
                ]);
            }
        });
        return redirect()->route('manager.integration-transfers.index')->with('success', 'Permintaan transfer ke AdhijasaRental berhasil dibuat.');
    }

    public function show(ExternalTransfer $transfer): View
    {
        $transfer->load(['sourceDivision','destinationDivision','details']);
        return view('manager.integration-transfers.show',compact('transfer'));
    }

    public function approve(ExternalTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->status==='pending',409);
        $transfer->update(['status'=>'approved','approved_by'=>auth()->id(),'approved_at'=>now()]);
        return back()->with('success','Permintaan integrasi disetujui.');
    }

    public function ship(ExternalTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->direction==='outbound' && $transfer->status==='approved',409);
        DB::transaction(function() use($transfer){
            $locked=ExternalTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            foreach($locked->details as $detail){
                if($detail->item_type==='accessory'){
                    $accessory=Accessories::where('divisi_id',$locked->source_division_id)
                        ->where('code_acces',$detail->item_code)->lockForUpdate()->firstOrFail();
                    if((int)$accessory->stok < $detail->quantity) throw ValidationException::withMessages(['stock'=>'Stok '.$accessory->name.' tidak mencukupi.']);
                    $accessory->decrement('stok',$detail->quantity);
                }else{
                    $item=ItemIn::where('divisi_id',$locked->source_division_id)
                        ->where('no_seri',$detail->serial_number)->lockForUpdate()->firstOrFail();
                    if((int)$item->status!==0) throw ValidationException::withMessages(['item'=>'Item '.$item->no_seri.' tidak tersedia.']);
                    $item->update(['status'=>4]);
                }
            }
            $locked->update(['status'=>'shipped','shipped_by'=>auth()->id(),'shipped_at'=>now()]);
        });
        $sent = ExternalTransfer::with('details')->findOrFail($transfer->id);
        IntegrationOutbox::create([
            'event_uuid' => (string) Str::uuid(),
            'event_type' => 'transfer.requested',
            'aggregate_type' => ExternalTransfer::class,
            'aggregate_id' => (string) $sent->id,
            'payload' => [
                'external_request_id' => $sent->uuid,
                'source_system' => 'PenjualanApp',
                'destination_system' => 'AdhijasaRental',
                'source_division_code' => $sent->source_division_code,
                'destination_division_code' => $sent->destination_division_code,
                'items' => $sent->details->where('item_type','item')->map(fn($d)=>[
                    'serial_number'=>$d->serial_number,'asset_code'=>$d->item_code,
                    'name'=>$d->item_name,'category_name'=>$d->category_name,
                ])->values()->all(),
                'accessories' => $sent->details->where('item_type','accessory')->map(fn($d)=>[
                    'code'=>$d->item_code,'name'=>$d->item_name,'quantity'=>$d->quantity,
                ])->values()->all(),
                'notes' => $sent->notes,
            ],
            'status' => 'pending',
            'available_at' => now(),
        ]);
        return back()->with('success','Transfer keluar dikirim. Stok PenjualanApp sudah dikurangi dan notifikasi integrasi masuk antrean.');

    }

    public function receive(ExternalTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->direction==='inbound' && $transfer->status==='shipped',409);
        DB::transaction(function() use($transfer){
            $locked=ExternalTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            $destinationId=$locked->destination_division_id;
            foreach($locked->details as $detail){
                if($detail->item_type==='accessory'){
                    $accessory=Accessories::where('divisi_id',$destinationId)
                        ->where('code_acces',$detail->item_code)->lockForUpdate()->first();
                    if(!$accessory){
                        $accessory=Accessories::create([
                            'divisi_id'=>$destinationId,'name'=>$detail->item_name,
                            'price'=>'0','capital_price'=>'0','code_acces'=>$detail->item_code,
                            'stok'=>$detail->quantity,
                        ]);
                    }else{
                        $accessory->increment('stok',$detail->quantity);
                    }
                }else{
                    $category=ItemCategory::firstOrCreate(['name'=>$detail->category_name ?: 'Transfer Integrasi']);
                    $item=ItemIn::where('no_seri',$detail->serial_number)->lockForUpdate()->first();
                    $values=[
                        'itemcategory_id'=>$category->id,'divisi_id'=>$destinationId,
                        'name'=>$detail->item_name,'no_seri'=>$detail->serial_number,
                        'price'=>'0','capital_price'=>'0','kode_msk'=>$locked->external_request_id,
                        'ppn'=>'0','status'=>0,
                    ];
                    if($item) $item->update($values); else ItemIn::create($values);
                }
            }
            $locked->update(['status'=>'received','received_by'=>auth()->id(),'received_at'=>now()]);
        });
        IntegrationOutbox::create([
            'event_uuid' => (string) Str::uuid(),
            'event_type' => 'transfer.status',
            'aggregate_type' => ExternalTransfer::class,
            'aggregate_id' => (string) $transfer->id,
            'payload' => ['external_request_id' => $transfer->external_request_id, 'status' => 'received'],
            'status' => 'pending',
            'available_at' => now(),
        ]);
        return back()->with('success','Transfer masuk diterima, stok tujuan diperbarui, dan konfirmasi dikirim ke AdhijasaRental.');

    }

    public function reject(ExternalTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->status==='pending',409);
        $transfer->update(['status'=>'rejected','approved_by'=>auth()->id(),'approved_at'=>now()]);
        return back()->with('success','Permintaan integrasi ditolak.');
    }
}
