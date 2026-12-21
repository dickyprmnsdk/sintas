<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Students only have a handful of pages, so they sit directly in the sidebar
 * instead of under a "Tugas Akhir" group: the group's submenus move to the
 * top level, after the existing menus, and the empty group is removed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $group = DB::table('menus')->where('tag', 'thesis')->whereNull('parent_id')->first();

        if ($group === null) {
            return;
        }

        $next = (int) DB::table('menus')->whereNull('parent_id')->max('sort_order');

        foreach (DB::table('menus')->where('parent_id', $group->id)->orderBy('sort_order')->orderBy('id')->get() as $menu) {
            DB::table('menus')->where('id', $menu->id)->update(['parent_id' => null, 'sort_order' => ++$next]);
        }

        DB::table('menus')->where('id', $group->id)->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tags = ['eligibility', 'title-submission', 'student-supervision', 'my-documents', 'proposal-seminar', 'final-defense', 'revision', 'student-yudisium'];

        if (DB::table('menus')->where('tag', 'thesis')->exists()) {
            return;
        }

        $groupId = DB::table('menus')->insertGetId([
            'tag' => 'thesis',
            'title' => 'Tugas Akhir',
            'title_en' => 'Final Project',
            'url' => null,
            'icon' => 'BookOpenCheck',
            'permission' => 'theses',
            'parent_id' => null,
            'is_enabled' => true,
            'sort_order' => (int) DB::table('menus')->whereNull('parent_id')->whereNotIn('tag', $tags)->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($tags as $order => $tag) {
            DB::table('menus')->where('tag', $tag)->update(['parent_id' => $groupId, 'sort_order' => $order + 1]);
        }
    }
};
