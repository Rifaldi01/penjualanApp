<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalTransferDetail extends Model
{
    protected $fillable = ['external_transfer_id','item_type','item_code','item_name','serial_number','category_name','quantity'];
    protected function casts(): array { return ['quantity'=>'integer']; }
    public function transfer() { return $this->belongsTo(ExternalTransfer::class,'external_transfer_id'); }
}
