<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_integration_transfer_lines', function (Blueprint $table) {
            $table->uuid('integration_uuid')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable values safe; legacy Item transfers may not have a UUID.
    }
};
