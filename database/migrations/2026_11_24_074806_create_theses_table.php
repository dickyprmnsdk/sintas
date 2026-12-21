<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('theses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('study_program_id')->constrained()->restrictOnDelete();
            /*
             * Equals student_id while the thesis is active and null afterwards.
             * Its unique index allows only one active thesis per student,
             * which MySQL cannot express with a partial index.
             */
            $table->unsignedBigInteger('active_student_id')->nullable()->unique();
            $table->string('title')->nullable();
            $table->timestamp('title_approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('theses');
    }
};
