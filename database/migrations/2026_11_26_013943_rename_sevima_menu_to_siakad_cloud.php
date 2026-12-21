<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The campus knows the academic system as SIAKAD Cloud; SEVIMA is only its
 * vendor. Menus still carrying the old default title are renamed; a title
 * changed in Manajemen Menu is left as it is.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menus')->where('tag', 'sync')->where('title', 'Sinkronisasi SEVIMA')->update(['title' => 'Sinkronisasi SIAKAD Cloud']);
        DB::table('menus')->where('tag', 'sync')->where('title_en', 'SEVIMA Sync')->update(['title_en' => 'SIAKAD Cloud Sync']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menus')->where('tag', 'sync')->where('title', 'Sinkronisasi SIAKAD Cloud')->update(['title' => 'Sinkronisasi SEVIMA']);
        DB::table('menus')->where('tag', 'sync')->where('title_en', 'SIAKAD Cloud Sync')->update(['title_en' => 'SEVIMA Sync']);
    }
};
