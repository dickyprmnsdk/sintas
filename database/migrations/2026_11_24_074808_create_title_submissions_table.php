<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every submission is kept: a resubmission after "revision requested" or
 * "rejected" is a new row, so the full history stays visible.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('title_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->string('title');
            $table->text('summary');
            $table->string('status', 30)->index();
            $table->timestamp('submitted_at');

            /* Eligibility as checked at the moment of submission. */
            $table->json('eligibility');
            $table->foreignId('requirement_rule_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_snapshot_id')->nullable()->constrained()->nullOnDelete();

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('title_submissions');
    }
};
