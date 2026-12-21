<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional presentation slides (PPT) sent together with a draft version
     * in the supervision chat, stored on the private disk.
     */
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->string('presentation_path')->nullable()->after('size');
            $table->string('presentation_name')->nullable()->after('presentation_path');
            $table->unsignedBigInteger('presentation_size')->nullable()->after('presentation_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropColumn(['presentation_path', 'presentation_name', 'presentation_size']);
        });
    }
};
