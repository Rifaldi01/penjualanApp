<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacy = DB::table('integration_partners')->where('system_code', 'rentalapp')->first();
        $current = DB::table('integration_partners')->where('system_code', 'rentaldnd')->first();

        $accessoryConflict = DB::table('rental_accessory_mappings as legacy')
            ->join('rental_accessory_mappings as current', function ($join) {
                $join->where('current.remote_system', '=', 'rentaldnd')
                    ->where(function ($keys) {
                        $keys->whereColumn('current.integration_uuid', 'legacy.integration_uuid')
                            ->orWhereColumn('current.accessories_id', '=', 'legacy.accessories_id')
                            ->orWhereColumn('current.remote_accessories_id', '=', 'legacy.remote_accessories_id');
                    });
            })->where('legacy.remote_system', 'rentalapp')->exists();
        $itemConflict = DB::table('rental_item_mappings as legacy')
            ->join('rental_item_mappings as current', function ($join) {
                $join->where('current.remote_system', '=', 'rentaldnd')
                    ->where(function ($keys) {
                        $keys->whereColumn('current.integration_uuid', 'legacy.integration_uuid')
                            ->orWhereColumn('current.item_id', '=', 'legacy.item_id')
                            ->orWhereColumn('current.remote_item_id', '=', 'legacy.remote_item_id')
                            ->orWhereColumn('current.serial_number', '=', 'legacy.serial_number');
                    });
            })->where('legacy.remote_system', 'rentalapp')->exists();

        if ($legacy && $current) {
            throw new RuntimeException(
                'Both rentalapp and rentaldnd integration partners exist. Reconcile their credentials and permissions before running this migration.'
            );
        }

        if ($accessoryConflict || $itemConflict) {
            throw new RuntimeException('RentalApp and RentalDnd have conflicting UUID, local ID, remote ID, or serial-number mappings. Resolve them before running this migration.');
        }

        if ($legacy) {
            DB::table('integration_partners')
                ->where('id', $legacy->id)
                ->update([
                    'system_code' => 'rentaldnd',
                    'name' => 'RentalDnd',
                    'updated_at' => now(),
                ]);
        }
        DB::table('rental_accessory_mappings')->where('remote_system', 'rentalapp')->update(['remote_system' => 'rentaldnd', 'updated_at' => now()]);
        DB::table('rental_item_mappings')->where('remote_system', 'rentalapp')->update(['remote_system' => 'rentaldnd', 'updated_at' => now()]);
        DB::table('rental_integration_transfers')->where('requester_system', 'rentalapp')->update(['requester_system' => 'rentaldnd', 'updated_at' => now()]);
        DB::table('rental_integration_transfers')->where('provider_system', 'rentalapp')->update(['provider_system' => 'rentaldnd', 'updated_at' => now()]);
    }

    public function down(): void
    {
        $current = DB::table('integration_partners')->where('system_code', 'rentaldnd')->first();

        DB::table('rental_accessory_mappings')->where('remote_system', 'rentaldnd')->update(['remote_system' => 'rentalapp', 'updated_at' => now()]);
        DB::table('rental_item_mappings')->where('remote_system', 'rentaldnd')->update(['remote_system' => 'rentalapp', 'updated_at' => now()]);
        DB::table('rental_integration_transfers')->where('requester_system', 'rentaldnd')->update(['requester_system' => 'rentalapp', 'updated_at' => now()]);
        DB::table('rental_integration_transfers')->where('provider_system', 'rentaldnd')->update(['provider_system' => 'rentalapp', 'updated_at' => now()]);

        if ($current) {
            DB::table('integration_partners')
                ->where('id', $current->id)
                ->update([
                    'system_code' => 'rentalapp',
                    'name' => 'RentalApp',
                    'updated_at' => now(),
                ]);
        }
    }
};
