<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalIntegrationTransferLine extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array'];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(RentalIntegrationTransfer::class, 'transfer_id');
    }

    public function accessory(): BelongsTo
    {
        return $this->belongsTo(Accessories::class, 'accessories_id')->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
