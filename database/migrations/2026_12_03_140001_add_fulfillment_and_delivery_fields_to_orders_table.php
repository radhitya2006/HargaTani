<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfillment_method', 20)->default('ambil')->after('notes');
            $table->string('delivery_district', 50)->nullable()->after('fulfillment_method');
            $table->string('delivery_address', 250)->nullable()->after('delivery_district');
            $table->string('buyer_contact', 120)->nullable()->after('delivery_address');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['fulfillment_method', 'delivery_district', 'delivery_address', 'buyer_contact']);
        });
    }
};
