<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->boolean('central_management_enabled')->default(false)->after('enrollment_status');
        });
    }

    public function down(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->dropColumn('central_management_enabled');
        });
    }
};
