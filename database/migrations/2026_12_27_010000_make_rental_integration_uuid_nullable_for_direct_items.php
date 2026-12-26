<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE rental_integration_transfer_lines MODIFY integration_uuid CHAR(36) NULL');
    }

    public function down(): void
    {
        // Intentionally keep nullable: direct serial-based Item transfers may have NULL UUIDs.
    }
};
