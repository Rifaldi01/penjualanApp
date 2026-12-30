<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->unsignedBigInteger('central_config_version')->default(1)->after('permissions');
            $table->unsignedBigInteger('remote_config_version')->default(0)->after('central_config_version');
            $table->timestamp('last_config_published_at')->nullable()->after('last_connected_at');
            $table->timestamp('last_config_acknowledged_at')->nullable()->after('last_config_published_at');
            $table->timestamp('last_heartbeat_at')->nullable()->after('last_config_acknowledged_at');
            $table->string('enrollment_status', 30)->default('legacy')->after('last_heartbeat_at');
        });
    }

    public function down(): void
    {
        Schema::table('integration_partners', function (Blueprint $table) {
            $table->dropColumn([
                'central_config_version',
                'remote_config_version',
                'last_config_published_at',
                'last_config_acknowledged_at',
                'last_heartbeat_at',
                'enrollment_status',
            ]);
        });
    }
};
