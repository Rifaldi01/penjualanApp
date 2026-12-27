<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_partners', function (Blueprint $table) {
            $table->id();
            $table->string('system_code', 50)->unique();
            $table->string('name', 100);
            $table->string('base_url', 500)->nullable();
            // Key issued by PenjualanApp to the remote application (one-way hash for inbound auth).
            $table->string('api_key_hash', 64)->nullable()->index();
            // Remote application's API key used by PenjualanApp for outbound requests.
            $table->text('remote_api_key')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_partners');
    }
};
