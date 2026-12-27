<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_accessory_mappings', function (Blueprint $table) {
            $table->id();
            $table->uuid('integration_uuid')->unique();
            $table->foreignId('accessories_id')->constrained('accessories')->cascadeOnDelete();
            $table->string('remote_system', 40)->default('rental');
            $table->timestamps();
            $table->unique(['accessories_id', 'remote_system'], 'rental_accessory_local_unique');
        });

        Schema::create('rental_item_mappings', function (Blueprint $table) {
            $table->id();
            $table->uuid('integration_uuid')->unique();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('serial_number', 120);
            $table->string('remote_system', 40)->default('rental');
            $table->timestamps();
            $table->unique(['item_id', 'remote_system'], 'rental_item_local_unique');
            $table->unique(['serial_number', 'remote_system'], 'rental_item_serial_unique');
        });

        Schema::create('rental_integration_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('transfer_uuid')->unique();
            $table->string('direction', 20); // incoming: Rental requests Penjualan; outgoing: Penjualan requests Rental
            $table->string('requester_system', 40);
            $table->string('provider_system', 40);
            $table->string('status', 30)->default('pending');
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('source_division_id')->nullable()->constrained('divisis')->nullOnDelete();
            $table->foreignId('destination_division_id')->nullable()->constrained('divisis')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('stock_moved_at')->nullable();
            $table->timestamp('stock_returned_at')->nullable();
            $table->timestamps();
            $table->index(['direction', 'status']);
            $table->index(['requester_system', 'provider_system'], 'rental_transfer_system_idx');
        });

        Schema::create('rental_integration_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('rental_integration_transfers')->cascadeOnDelete();
            $table->string('item_type', 20);
            $table->unsignedBigInteger('remote_item_id');
            $table->uuid('integration_uuid');
            $table->foreignId('accessories_id')->nullable()->constrained('accessories')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('name', 255);
            $table->string('serial_number', 120)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['item_type', 'remote_item_id'], 'rental_transfer_line_remote_idx');
            $table->index('integration_uuid');
            $table->index(['item_id', 'serial_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_integration_transfer_lines');
        Schema::dropIfExists('rental_integration_transfers');
        Schema::dropIfExists('rental_item_mappings');
        Schema::dropIfExists('rental_accessory_mappings');
    }
};
