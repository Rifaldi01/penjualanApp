<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacy = DB::table('integration_partners')->where('system_code', 'rentalapp')->first();
        $current = DB::table('integration_partners')->where('system_code', 'rentaldnd')->first();

        if ($legacy && $current) {
            throw new RuntimeException(
                'Both rentalapp and rentaldnd integration partners exist. Reconcile their credentials and permissions before running this migration.'
            );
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
    }

    public function down(): void
    {
        $current = DB::table('integration_partners')->where('system_code', 'rentaldnd')->first();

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
