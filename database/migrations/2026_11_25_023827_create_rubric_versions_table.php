<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versioned assessment rubrics per activity type, optionally per study
 * program. A change creates a new version; results keep the version used.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rubric_versions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('study_program_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->decimal('passing_score', 5, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'study_program_id', 'version'], 'rubric_versions_scope_version_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubric_versions');
    }
};
