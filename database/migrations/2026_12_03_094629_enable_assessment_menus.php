<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Examiners and supervisors now score seminars and defenses in SINTASI, and
 * the Sekprodi decides the outcome from those scores, so the Penilaian and
 * Rubrik Penilaian menus are switched on.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menus')->whereIn('tag', ['assessments', 'rubrics'])->update(['is_enabled' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menus')->whereIn('tag', ['assessments', 'rubrics'])->update(['is_enabled' => false]);
    }
};
