<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('crop_type', 80);
            $table->date('planted_on');
            $table->string('district', 50);
            $table->string('bmkg_adm4', 20);
            $table->json('polygon_geojson');
            $table->decimal('centroid_lat', 10, 7);
            $table->decimal('centroid_lng', 10, 7);
            $table->decimal('area_hectares', 10, 4);
            $table->string('notes', 500)->nullable();
            $table->boolean('recommendation_stale')->default(false);
            $table->string('recommendation_stale_reason', 120)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });

        Schema::create('field_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('fields')->cascadeOnDelete();
            $table->date('observed_on');
            $table->timestamp('observed_at')->nullable();
            $table->string('scene_id', 120)->nullable();
            $table->string('source', 40);
            $table->decimal('b04_red', 8, 6);
            $table->decimal('b08_nir', 8, 6);
            $table->decimal('ndvi', 7, 4);
            $table->decimal('cloud_cover_pct', 5, 2)->nullable();
            $table->timestamp('fetched_at');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['field_id', 'observed_on']);
            $table->index(['field_id', 'observed_on']);
        });

        Schema::create('field_weather_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('fields')->cascadeOnDelete();
            $table->string('bmkg_adm4', 20);
            $table->string('location_label', 160)->nullable();
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->unsignedSmallInteger('humidity_pct')->nullable();
            $table->decimal('wind_speed_kmh', 5, 2)->nullable();
            $table->unsignedSmallInteger('cloud_cover_pct')->nullable();
            $table->decimal('precipitation_mm', 6, 2)->nullable();
            $table->string('weather_desc', 100)->nullable();
            $table->json('forecast_summary')->nullable();
            $table->timestamp('analysis_at')->nullable();
            $table->timestamp('forecast_for')->nullable();
            $table->timestamp('fetched_at');
            $table->string('source_url', 255);

            $table->index(['field_id', 'fetched_at']);
        });

        Schema::create('field_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('fields')->cascadeOnDelete();
            $table->foreignId('field_observation_id')->nullable()->constrained('field_observations')->nullOnDelete();
            $table->foreignId('field_weather_snapshot_id')->nullable()->constrained('field_weather_snapshots')->nullOnDelete();
            $table->string('condition_level', 30);
            $table->text('summary');
            $table->json('possible_factors');
            $table->json('recommended_actions');
            $table->string('confidence_level', 20);
            $table->string('confidence_note', 255)->nullable();
            $table->boolean('field_inspection_needed')->default(false);
            $table->string('inspection_reason', 255)->nullable();
            $table->string('trigger_reason', 60);
            $table->json('context_snapshot');
            $table->boolean('ai_generated')->default(true);
            $table->timestamp('generated_at');

            $table->index(['field_id', 'generated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_recommendations');
        Schema::dropIfExists('field_weather_snapshots');
        Schema::dropIfExists('field_observations');
        Schema::dropIfExists('fields');
    }
};
