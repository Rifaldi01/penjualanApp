<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $accessoryConflict = DB::table('rental_accessory_mappings as legacy')
            ->join('rental_accessory_mappings as current', function ($join) {
                $join->on('current.accessories_id', '=', 'legacy.accessories_id')
                    ->where('current.remote_system', '=', 'rentaladhijasa');
            })
            ->where('legacy.remote_system', 'rental')
            ->exists();

        $itemConflict = DB::table('rental_item_mappings as legacy')
            ->join('rental_item_mappings as current', function ($join) {
                $join->on('current.item_id', '=', 'legacy.item_id')
                    ->where('current.remote_system', '=', 'rentaladhijasa');
            })
            ->where('legacy.remote_system', 'rental')
            ->exists();

        if ($accessoryConflict || $itemConflict) {
            throw new RuntimeException(
                'Legacy Rental mappings conflict with RentalAdhijasa mappings. Resolve duplicate partner mappings before running this migration.'
            );
        }

        DB::table('rental_accessory_mappings')->where('remote_system', 'rental')
            ->update(['remote_system' => 'rentaladhijasa', 'updated_at' => now()]);
        DB::table('rental_item_mappings')->where('remote_system', 'rental')
            ->update(['remote_system' => 'rentaladhijasa', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('rental_accessory_mappings')->where('remote_system', 'rentaladhijasa')
            ->update(['remote_system' => 'rental', 'updated_at' => now()]);
        DB::table('rental_item_mappings')->where('remote_system', 'rentaladhijasa')
            ->update(['remote_system' => 'rental', 'updated_at' => now()]);
    }
};
