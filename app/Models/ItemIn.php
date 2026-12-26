<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemIn extends Model
{
    use HasFactory;
    protected $guarded = [];\n\n    protected $casts = ['is_external' => 'boolean'];

    public function cat()
    {
        return $this->belongsTo(ItemCategory::class, 'itemcategory_id', 'id');
    }
    public function divisi()
    {
        return $this->belongsTo(Divisi::class);
    }
}
