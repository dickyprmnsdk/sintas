<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scored parts of a rubric version; weights of a version add up to 100.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rubric_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_version_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('weight', 5, 2);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubric_components');
    }
};
