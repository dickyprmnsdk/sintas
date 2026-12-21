<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The student's eligibility now shows on the dashboard, so its own menu is
 * switched off (Manajemen Menu can switch it back on; the page still works).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menus')->where('tag', 'eligibility')->update(['is_enabled' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menus')->where('tag', 'eligibility')->update(['is_enabled' => true]);
    }
};
