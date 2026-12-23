<?php

namespace App\Http\Controllers\manager;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\ExternalTransfer;
use App\Models\ExternalTransferDetail;
use App\Models\ItemCategory;
use App\Models\ItemIn;
use Illuminate\Http\RedirectResponse;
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
        return back()->with('success','Transfer keluar dikirim. Stok PenjualanApp sudah dikurangi.');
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
        return back()->with('success','Transfer masuk diterima dan stok tujuan diperbarui.');
    }

    public function reject(ExternalTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->status==='pending',409);
        $transfer->update(['status'=>'rejected','approved_by'=>auth()->id(),'approved_at'=>now()]);
        return back()->with('success','Permintaan integrasi ditolak.');
    }
}
