<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_integration_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('transfer_id');
            $table->string('notification_type', 32);
            $table->timestamp('read_at');
            $table->timestamps();
            $table->unique(['user_id', 'transfer_id', 'notification_type'], 'rental_integration_notification_reads_unique');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_integration_notification_reads');
    }
};
