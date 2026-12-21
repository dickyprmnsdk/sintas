<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic document numbers (decree letters, invitations, ...), e.g.
 * "SK/2026/XI/007", maintained in Manajemen Nomor Urut.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('module', 100)->unique();
            $table->string('prefix', 50);
            $table->string('format', 150);
            $table->unsignedInteger('next_number')->default(1);
            $table->unsignedSmallInteger('increment')->default(1);
            $table->unsignedTinyInteger('padding')->default(3);
            $table->string('reset_type', 10)->default('none');
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('month')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('numbering_sequences');
    }
};
