<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manajemen Langkah: multi-step approval flows. A workflow targets one kind
 * of record (by alias, never a class name from a URL), its steps run in
 * order, and each step needs any one or all of its approvers.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('subject', 100)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('order');
            $table->string('approval_type', 10)->default('any');
            $table->timestamps();

            $table->unique(['workflow_id', 'order']);
        });

        Schema::create('workflow_step_approvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_step_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['workflow_step_id', 'user_id']);
        });

        Schema::create('workflow_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->morphs('subject');
            $table->foreignId('current_step_id')->nullable()->constrained('workflow_steps')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('workflow_approval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_approval_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workflow_step_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_approval_logs');
        Schema::dropIfExists('workflow_approvals');
        Schema::dropIfExists('workflow_step_approvers');
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflows');
    }
};
