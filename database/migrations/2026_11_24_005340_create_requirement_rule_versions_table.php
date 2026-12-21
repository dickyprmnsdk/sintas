<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requirement rules are never edited in place: every change adds a new
 * version, so past eligibility decisions can name the exact rule they used.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('requirement_rule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_program_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 40);
            $table->unsignedInteger('version');
            $table->decimal('min_gpa', 3, 2)->nullable();
            $table->unsignedSmallInteger('min_credits')->nullable();
            $table->boolean('requires_financial_clearance')->default(true);
            $table->boolean('requires_active_status')->default(true);
            $table->unsignedSmallInteger('max_data_age_days');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['study_program_id', 'stage', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requirement_rule_versions');
    }
};
