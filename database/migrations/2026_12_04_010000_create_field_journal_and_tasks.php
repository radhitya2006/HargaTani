<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->date('occurred_on');
            $table->string('category', 30);
            $table->text('notes');
            $table->unsignedBigInteger('cost_rupiah')->default(0);
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['field_id', 'occurred_on']);
        });
        Schema::create('field_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_recommendation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('action_index')->nullable();
            $table->text('title');
            $table->text('reason')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['field_id', 'field_recommendation_id', 'action_index'], 'field_task_action_unique');
            $table->index(['field_id', 'completed_at', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_tasks');
        Schema::dropIfExists('field_journal_entries');
    }
};
