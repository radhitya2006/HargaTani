<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_prices', function (Blueprint $table) {
            $table->string('region', 20)->default('bali');
            $table->unique(['commodity', 'province', 'region', 'market_type', 'observed_on'], 'market_prices_region_unique');
            $table->dropUnique(['commodity', 'province', 'market_type', 'observed_on']);
        });
        Schema::table('price_sync_runs', function (Blueprint $table) {
            $table->string('region', 20)->default('bali');
        });
    }

    public function down(): void
    {
        if (DB::table('market_prices')->where('region', '!=', 'bali')->exists()
            || DB::table('price_sync_runs')->where('region', '!=', 'bali')->exists()) {
            throw new RuntimeException('Arsipkan dan keluarkan data harga serta riwayat sinkronisasi daerah sebelum rollback.');
        }
        Schema::table('market_prices', function (Blueprint $table) {
            $table->unique(['commodity', 'province', 'market_type', 'observed_on']);
            $table->dropUnique('market_prices_region_unique');
            $table->dropColumn('region');
        });
        Schema::table('price_sync_runs', function (Blueprint $table) {
            $table->dropColumn('region');
        });
    }
};
