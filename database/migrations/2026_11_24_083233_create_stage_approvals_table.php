<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A supervisor's formal approval ("ACC") for a stage, tied to one draft
 * version. A newer approval by the same assignment revokes the older one, so
 * a lecturer is never counted twice.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stage_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained('theses')->cascadeOnDelete();
            $table->foreignId('supervisor_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 40);
            $table->foreignId('document_version_id')->constrained()->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('approved_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['thesis_id', 'stage', 'revoked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_approvals');
    }
};
