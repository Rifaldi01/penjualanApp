<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $accessoryConflict = DB::table('rental_accessory_mappings as legacy')
            ->join('rental_accessory_mappings as current', function ($join) {
                $join->where('current.remote_system', '=', 'rentaladhijasa')
                    ->where(function ($keys) {
                        $keys->whereColumn('current.integration_uuid', 'legacy.integration_uuid')
                            ->orWhereColumn('current.accessories_id', '=', 'legacy.accessories_id')
                            ->orWhereColumn('current.remote_accessories_id', '=', 'legacy.remote_accessories_id');
                    });
            })
            ->where('legacy.remote_system', 'rental')
            ->exists();

        $itemConflict = DB::table('rental_item_mappings as legacy')
            ->join('rental_item_mappings as current', function ($join) {
                $join->where('current.remote_system', '=', 'rentaladhijasa')
                    ->where(function ($keys) {
                        $keys->whereColumn('current.integration_uuid', 'legacy.integration_uuid')
                            ->orWhereColumn('current.item_id', '=', 'legacy.item_id')
                            ->orWhereColumn('current.remote_item_id', '=', 'legacy.remote_item_id')
                            ->orWhereColumn('current.serial_number', '=', 'legacy.serial_number');
                    });
            })
            ->where('legacy.remote_system', 'rental')
            ->exists();

        if ($accessoryConflict || $itemConflict) {
            throw new RuntimeException(
                'Legacy Rental mappings conflict with RentalAdhijasa mappings by UUID, local ID, remote ID, or serial number. Resolve duplicate partner mappings before running this migration.'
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
