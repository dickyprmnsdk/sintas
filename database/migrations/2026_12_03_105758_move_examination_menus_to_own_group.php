<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Examining seminars and defenses is a separate duty from supervising, so
 * Jadwal Saya and Penilaian move from "Bimbingan Dosen" into their own
 * "Pengujian Dosen" group, guarded by the new `r-lecturer-examinations`
 * permission (lecturers receive it through the permission seeder).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        (new RolesAndPermissionsSeeder)->run();

        $supervision = DB::table('menus')->where('tag', 'lecturer-supervision')->whereNull('parent_id')->first();

        if ($supervision === null || DB::table('menus')->where('tag', 'lecturer-examination')->exists()) {
            return;
        }

        DB::table('menus')->whereNull('parent_id')->where('sort_order', '>', $supervision->sort_order)->increment('sort_order');

        $groupId = DB::table('menus')->insertGetId([
            'tag' => 'lecturer-examination',
            'title' => 'Pengujian Dosen',
            'title_en' => 'Lecturer Examinations',
            'url' => null,
            'icon' => 'ClipboardCheck',
            'permission' => 'lecturer-examinations',
            'parent_id' => null,
            'is_enabled' => true,
            'sort_order' => $supervision->sort_order + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['my-schedules', 'assessments'] as $order => $tag) {
            DB::table('menus')->where('tag', $tag)->update(['parent_id' => $groupId, 'sort_order' => $order + 1]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $supervision = DB::table('menus')->where('tag', 'lecturer-supervision')->first();
        $group = DB::table('menus')->where('tag', 'lecturer-examination')->first();

        if ($supervision === null || $group === null) {
            return;
        }

        $next = (int) DB::table('menus')->where('parent_id', $supervision->id)->max('sort_order');

        foreach (['my-schedules', 'assessments'] as $tag) {
            DB::table('menus')->where('tag', $tag)->update(['parent_id' => $supervision->id, 'sort_order' => ++$next]);
        }

        DB::table('menus')->where('id', $group->id)->delete();
        DB::table('menus')->whereNull('parent_id')->where('sort_order', '>', $group->sort_order)->decrement('sort_order');
    }
};
