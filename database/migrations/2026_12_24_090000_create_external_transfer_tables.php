<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('external_transfers')) {
            Schema::create('external_transfers', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('external_request_id', 120)->unique();
                $table->string('partner_code', 40);
                $table->string('direction', 12);
                $table->string('source_division_code', 40);
                $table->string('destination_division_code', 40);
                $table->foreignId('source_division_id')->nullable()->constrained('divisis')->nullOnDelete();
                $table->foreignId('destination_division_id')->nullable()->constrained('divisis')->nullOnDelete();
                $table->string('status', 20)->default('pending');
                $table->text('notes')->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('shipped_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamps();
                $table->index(['direction','status']);
            });
        }

        if (!Schema::hasTable('external_transfer_details')) {
            Schema::create('external_transfer_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('external_transfer_id')->constrained('external_transfers')->cascadeOnDelete();
                $table->string('item_type', 20);
                $table->string('item_code', 80);
                $table->string('item_name', 160);
                $table->string('serial_number', 120)->nullable();
                $table->string('category_name', 120)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
                $table->index(['item_type','item_code']);
                $table->index('serial_number');
            });
        }
    }

    public function down(): void
    {
        // Keep cross-system transfer audit history.
    }
};
