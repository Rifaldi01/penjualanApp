<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->string('remote_app_version', 80)->nullable()->after('enrollment_status');
            $table->string('remote_health', 20)->default('unknown')->after('remote_app_version');
        });
    }

    public function down(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->dropColumn(['remote_app_version', 'remote_health']);
        });
    }
};
