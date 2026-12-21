<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A supervisor's formal verdict on one draft version.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('draft_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supervisor_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            /* Explicit name: the generated one exceeds MySQL's 64-character limit. */
            $table->unique(['document_version_id', 'supervisor_assignment_id'], 'draft_reviews_version_assignment_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draft_reviews');
    }
};
