<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalTransfer extends Model
{
    protected $fillable = [
        'uuid','external_request_id','partner_code','direction',
        'source_division_code','destination_division_code',
        'source_division_id','destination_division_id','status','notes',
        'requested_by','approved_by','shipped_by','received_by',
        'approved_at','shipped_at','received_at',
    ];

    protected function casts(): array
    {
        return ['approved_at'=>'datetime','shipped_at'=>'datetime','received_at'=>'datetime'];
    }

    public function details() { return $this->hasMany(ExternalTransferDetail::class); }
    public function sourceDivision() { return $this->belongsTo(Divisi::class,'source_division_id'); }
    public function destinationDivision() { return $this->belongsTo(Divisi::class,'destination_division_id'); }
}
