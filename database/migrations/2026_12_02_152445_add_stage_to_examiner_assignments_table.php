<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Examiners are assigned per activity: the Kaprodi appoints examiners for
     * the S1 proposal seminar and, separately, for the final defense.
     * Existing assignments were all for the final defense.
     */
    public function up(): void
    {
        Schema::table('examiner_assignments', function (Blueprint $table) {
            $table->string('stage', 30)->default('final_defense')->after('lecturer_id');
            $table->index(['thesis_id', 'stage', 'ended_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('examiner_assignments', function (Blueprint $table) {
            $table->dropIndex(['thesis_id', 'stage', 'ended_at']);
            $table->dropColumn('stage');
        });
    }
};
