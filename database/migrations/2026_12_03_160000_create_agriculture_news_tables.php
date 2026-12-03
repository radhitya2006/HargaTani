<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('source', 40)->index();
            $table->char('url_hash', 64)->unique();
            $table->text('url');
            $table->string('title', 300);
            $table->text('excerpt');
            $table->text('image_url')->nullable();
            $table->string('category', 30)->index();
            $table->json('commodities');
            $table->timestamp('published_at')->index();
            $table->timestamp('fetched_at');
            $table->char('content_hash', 64);
            $table->json('analysis')->nullable();
            $table->char('analysis_fingerprint', 64)->nullable();
            $table->string('analysis_model', 100)->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('news_feed_statuses', function (Blueprint $table) {
            $table->string('source', 40)->primary();
            $table->timestamp('checked_at');
            $table->timestamp('succeeded_at')->nullable();
            $table->string('error')->nullable();
            $table->unsignedInteger('items_seen')->default(0);
            $table->unsignedInteger('items_imported')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_feed_statuses');
        Schema::dropIfExists('news_articles');
    }
};
