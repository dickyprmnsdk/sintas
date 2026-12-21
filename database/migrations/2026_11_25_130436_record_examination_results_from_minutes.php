<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lecturers grade on paper and the grades are entered once, in SIAKAD
 * Cloud/SEVIMA. SINTASI only records the outcome from the signed minutes
 * (berita acara): the rubric and score become optional, the scanned minutes
 * can be attached, and the in-app scoring menus are switched off (they can
 * be switched back on in Manajemen Menu).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const IN_APP_SCORING_MENUS = ['assessments', 'rubrics'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('examination_results', function (Blueprint $table) {
            $table->foreignId('rubric_version_id')->nullable()->change();
            $table->decimal('final_score', 5, 2)->nullable()->change();
            $table->string('minutes_path')->nullable()->after('notes');
            $table->string('minutes_original_name')->nullable()->after('minutes_path');
        });

        DB::table('menus')->whereIn('tag', self::IN_APP_SCORING_MENUS)->update(['is_enabled' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menus')->whereIn('tag', self::IN_APP_SCORING_MENUS)->update(['is_enabled' => true]);

        Schema::table('examination_results', function (Blueprint $table) {
            $table->dropColumn(['minutes_path', 'minutes_original_name']);
        });
    }
};
