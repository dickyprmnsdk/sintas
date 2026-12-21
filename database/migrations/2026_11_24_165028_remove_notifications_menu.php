<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Notifications moved from the sidebar to the bell in the top bar.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menus')->where('tag', 'notifications')->whereNull('parent_id')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('menus')->where('tag', 'notifications')->doesntExist()) {
            DB::table('menus')->insert([
                'title' => 'Notifikasi',
                'title_en' => 'Notifications',
                'url' => 'notifications.index',
                'tag' => 'notifications',
                'icon' => 'Bell',
                'permission' => 'notifications',
                'is_enabled' => true,
                'sort_order' => 99,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
