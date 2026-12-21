<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Number of D and E grades in the academic data, and the maximum a rule
     * allows (Pedoman Akademik Pasal 80: no E and at most one D to graduate).
     */
    public function up(): void
    {
        Schema::table('academic_snapshots', function (Blueprint $table) {
            $table->unsignedSmallInteger('d_grades_count')->nullable()->after('credits_earned');
            $table->unsignedSmallInteger('e_grades_count')->nullable()->after('d_grades_count');
        });

        Schema::table('requirement_rule_versions', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_d_grades')->nullable()->after('min_credits');
            $table->unsignedSmallInteger('max_e_grades')->nullable()->after('max_d_grades');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_snapshots', function (Blueprint $table) {
            $table->dropColumn(['d_grades_count', 'e_grades_count']);
        });

        Schema::table('requirement_rule_versions', function (Blueprint $table) {
            $table->dropColumn(['max_d_grades', 'max_e_grades']);
        });
    }
};
