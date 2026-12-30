<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_hub_connections', function (Blueprint $table) {
            $table->id();
            $table->string('source_system', 50);
            $table->string('target_system', 50);
            $table->string('target_base_url', 500)->nullable();
            $table->text('target_api_key')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('config_version')->default(1);
            $table->timestamp('last_updated_by_hub_at')->nullable();
            $table->timestamps();

            $table->unique(['source_system', 'target_system'], 'hub_source_target_unique');
            $table->index(['source_system', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_hub_connections');
    }
};
