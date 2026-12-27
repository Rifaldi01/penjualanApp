<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_accessory_mappings', function (Blueprint $table) {
            $table->unsignedBigInteger('remote_accessories_id')->nullable()->after('accessories_id');
            $table->unique(['remote_system', 'remote_accessories_id'], 'rental_accessory_remote_unique');
        });

        Schema::table('rental_item_mappings', function (Blueprint $table) {
            $table->unsignedBigInteger('remote_item_id')->nullable()->after('item_id');
            $table->unique(['remote_system', 'remote_item_id'], 'rental_item_remote_unique');
        });
    }

    public function down(): void
    {
        Schema::table('rental_item_mappings', function (Blueprint $table) {
            $table->dropUnique('rental_item_remote_unique');
            $table->dropColumn('remote_item_id');
        });

        Schema::table('rental_accessory_mappings', function (Blueprint $table) {
            $table->dropUnique('rental_accessory_remote_unique');
            $table->dropColumn('remote_accessories_id');
        });
    }
};
