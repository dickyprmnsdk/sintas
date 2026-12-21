<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Graduation decrees (SK kelulusan) of a yudisium period. A student counts
 * as officially graduated only once the decree including them is published.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('graduation_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_period_id')->constrained()->restrictOnDelete();
            $table->string('decree_number', 100)->unique();
            $table->date('decided_on');
            $table->text('notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('graduation_decision_id')->nullable()->after('verification_notes')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('graduation_decision_id');
        });

        Schema::dropIfExists('graduation_decisions');
    }
};
