<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if(Schema::hasTable('integration_outbox')) return;
        Schema::create('integration_outbox',function(Blueprint $table){
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->string('event_type',80);
            $table->string('aggregate_type',80);
            $table->string('aggregate_id',120);
            $table->json('payload');
            $table->string('status',20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['status','available_at']);
        });
    }
    public function down(): void {}
};
