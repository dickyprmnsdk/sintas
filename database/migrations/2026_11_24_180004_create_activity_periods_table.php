<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registration windows for proposal seminars and final defenses, opened by
 * the Sekprodi per study program, with the documents students must upload.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('activity_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_program_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('name', 150);
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->unsignedSmallInteger('quota')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['study_program_id', 'type', 'opens_at']);
        });

        Schema::create('activity_period_document_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();

            $table->unique(['activity_period_id', 'document_type_id'], 'period_document_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_period_document_type');
        Schema::dropIfExists('activity_periods');
    }
};
