<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academic data copied from SEVIMA. A new row is added only when the source
 * data changes, so the history shows what was known at each point in time.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sync_run_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->unsignedSmallInteger('credits_earned')->nullable();
            $table->string('academic_status', 30)->nullable();
            $table->string('financial_status', 20)->nullable();
            $table->string('academic_period_code', 20)->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->index(['student_id', 'synced_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_snapshots');
    }
};
