<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Accessories;
use App\Models\Divisi;
use App\Models\ExternalTransfer;
use App\Models\ItemCategory;
use App\Models\ItemIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IntegrationApiController extends Controller
{
    public function catalog(): JsonResponse
    {
        $divisions=Divisi::get(['id','name','kode','status']);
        $items=ItemIn::with(['divisi','cat'])->where('status',0)->get()
            ->map(fn($item)=>[
                'id'=>$item->id,'name'=>$item->name,'serial_number'=>$item->no_seri,
                'division_code'=>$item->divisi?->kode,'category'=>$item->cat?->name,
                'status'=>(int)$item->status,
            ]);
        $accessories=Accessories::with('divisi')->where('stok','>',0)->get()
            ->map(fn($a)=>[
                'id'=>$a->id,'code'=>$a->code_acces,'name'=>$a->name,
                'division_code'=>$a->divisi?->kode,'quantity'=>(int)$a->stok,
            ]);

        return response()->json([
            'system'=>config('app.name','PenjualanApp'),
            'generated_at'=>now()->toISOString(),
            'divisions'=>$divisions,
            'items'=>$items,
            'accessories'=>$accessories,
        ]);
    }

    public function storeTransfer(Request $request): JsonResponse
    {
        $data=$request->validate([
            'external_request_id'=>['required','string','max:120'],
            'source_system'=>['required','in:AdhijasaRental,PenjualanApp'],
            'destination_system'=>['required','in:AdhijasaRental,PenjualanApp','different:source_system'],
            'source_division_code'=>['required','string','max:40'],
            'destination_division_code'=>['required','string','max:40','different:source_division_code'],
            'items'=>['nullable','array'],
            'items.*.serial_number'=>['required','string','max:120'],
            'items.*.name'=>['nullable','string','max:160'],
            'items.*.category_name'=>['nullable','string','max:120'],
            'accessories'=>['nullable','array'],
            'accessories.*.code'=>['required','string','max:80'],
            'accessories.*.name'=>['nullable','string','max:160'],
            'accessories.*.quantity'=>['required','integer','min:1'],
            'notes'=>['nullable','string','max:2000'],
        ]);

        if(empty($data['items']) && empty($data['accessories'])) {
            throw ValidationException::withMessages(['items'=>'Minimal satu item atau accessories harus dikirim.']);
        }

        $existing=ExternalTransfer::where('external_request_id',$data['external_request_id'])->first();
        if($existing) return response()->json(['uuid'=>$existing->uuid,'status'=>$existing->status],200);

        if($data['source_system']!=='AdhijasaRental' || $data['destination_system']!=='PenjualanApp') {
            throw ValidationException::withMessages(['destination_system'=>'Endpoint ini hanya menerima transfer yang ditujukan ke PenjualanApp.']);
        }
        $source=null;
        $destination=Divisi::where('kode',$data['destination_division_code'])->firstOrFail();
        $direction='inbound';

        $transfer=DB::transaction(function() use($data,$source,$destination,$direction) {
            $transfer=ExternalTransfer::create([
                'uuid'=>(string)Str::uuid(),
                'external_request_id'=>$data['external_request_id'],
                'partner_code'=>'ADHIJASA_RENTAL',
                'direction'=>$direction,
                'source_division_code'=>$data['source_division_code'],
                'destination_division_code'=>$data['destination_division_code'],
                'source_division_id'=>null,
                'destination_division_id'=>$destination?->id,
                'status'=>'shipped',
                'shipped_at'=>now(),
                'notes'=>$data['notes']??null,
            ]);

            foreach($data['items']??[] as $row) {
                $itemName=$row['name']??'Item transfer';
                $categoryName=$row['category_name']??'Transfer Integrasi';
                if($direction==='outbound') {
                    $item=ItemIn::where('divisi_id',$source->id)->where('no_seri',$row['serial_number'])->where('status',0)->firstOrFail();
                    $itemName=$item->name;
                    $categoryName=$item->cat?->name??$categoryName;
                }
                $transfer->details()->create([
                    'item_type'=>'item','item_code'=>$row['serial_number'],
                    'item_name'=>$itemName,'serial_number'=>$row['serial_number'],
                    'category_name'=>$categoryName,'quantity'=>1,
                ]);
            }

            foreach($data['accessories']??[] as $row) {
                $name=$row['name']??$row['code'];
                if($direction==='outbound') {
                    $accessory=Accessories::where('divisi_id',$source->id)->where('code_acces',$row['code'])->firstOrFail();
                    if((int)$accessory->stok < (int)$row['quantity']) {
                        throw ValidationException::withMessages(['accessories'=>'Stok '.$accessory->name.' tidak mencukupi.']);
                    }
                    $name=$accessory->name;
                }
                $transfer->details()->create([
                    'item_type'=>'accessory','item_code'=>$row['code'],
                    'item_name'=>$name,'quantity'=>(int)$row['quantity'],
                ]);
            }
            return $transfer;
        });

        return response()->json(['message'=>'Permintaan transfer diterima.','uuid'=>$transfer->uuid,'status'=>$transfer->status],201);
    }

    public function transferStatus(string $uuid): JsonResponse
    {
        $transfer=ExternalTransfer::with(['sourceDivision','destinationDivision','details'])->where('external_request_id',$uuid)->orWhere('uuid',$uuid)->firstOrFail();
        return response()->json([
            'uuid'=>$transfer->uuid,'external_request_id'=>$transfer->external_request_id,
            'direction'=>$transfer->direction,'status'=>$transfer->status,
            'source_division_code'=>$transfer->source_division_code,
            'destination_division_code'=>$transfer->destination_division_code,
            'details'=>$transfer->details->map(fn($d)=>[
                'type'=>$d->item_type,'code'=>$d->item_code,'name'=>$d->item_name,
                'serial_number'=>$d->serial_number,'quantity'=>$d->quantity,
            ]),
            'approved_at'=>$transfer->approved_at,'shipped_at'=>$transfer->shipped_at,'received_at'=>$transfer->received_at,
        ]);
    }

    public function updateRemoteStatus(Request $request,string $uuid): JsonResponse
    {
        $data=$request->validate(['status'=>['required','in:shipped,received,rejected']]);
        $transfer=ExternalTransfer::where('external_request_id',$uuid)->firstOrFail();
        if ($transfer->status === $data['status']) {
            return response()->json(['uuid'=>$transfer->uuid,'status'=>$transfer->status]);
        }

        if($transfer->direction==='inbound' && $data['status']==='shipped' && $transfer->status==='approved') {
            $transfer->update(['status'=>'shipped','shipped_at'=>now()]);
        } elseif($transfer->direction==='outbound' && $data['status']==='received' && $transfer->status==='shipped') {
            $transfer->update(['status'=>'received','received_at'=>now()]);
        } elseif($data['status']==='rejected' && $transfer->status==='pending') {
            $transfer->update(['status'=>'rejected']);
        } else {
            throw ValidationException::withMessages(['status'=>'Transisi status transfer tidak valid.']);
        }

        return response()->json(['uuid'=>$transfer->uuid,'status'=>$transfer->status]);
    }
}
