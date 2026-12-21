<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The presentation slides (PPT) a student sends for a verified proposal
     * seminar or final defense, stored on the private disk. A new upload
     * replaces the previous file.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('presentation_path')->nullable()->after('verification_notes');
            $table->string('presentation_name')->nullable()->after('presentation_path');
            $table->unsignedBigInteger('presentation_size')->nullable()->after('presentation_name');
            $table->timestamp('presentation_uploaded_at')->nullable()->after('presentation_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['presentation_path', 'presentation_name', 'presentation_size', 'presentation_uploaded_at']);
        });
    }
};
