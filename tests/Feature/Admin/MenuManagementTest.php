<?php

use App\Enums\EducationLevel;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Menu;
use App\Models\Role as AppRole;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->seed(MenuSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function menuPayload(array $overrides = []): array
{
    return [
        'title' => 'Laporan',
        'title_en' => 'Reports',
        'url' => 'admin.study-programs.index',
        'tag' => 'reports',
        'icon' => 'FileText',
        'permission' => 'study-programs',
        'parent_id' => null,
        'is_enabled' => '1',
        'sort_order' => 5,
        ...$overrides,
    ];
}

test('administrators list menus with their parent', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.menus.index', ['search' => 'roles']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/menus/index')
            ->where('menus.data.0.tag', 'roles')
            ->where('menus.data.0.parent', 'Data Master')
            ->has('icons')
            ->where('parents', fn ($parents) => collect($parents)->pluck('title')->contains('Data Master')));
});

test('a menu needs an existing route, a known icon, and a top-level parent', function () {
    $child = Menu::where('tag', 'roles')->sole();

    $this->actingAs($this->admin)
        ->post(route('admin.menus.store'), menuPayload(['url' => 'nowhere.index', 'icon' => 'Rocket', 'parent_id' => $child->id]))
        ->assertSessionHasErrors(['url', 'icon', 'parent_id']);

    $this->actingAs($this->admin)
        ->post(route('admin.menus.store'), menuPayload(['parent_id' => Menu::where('tag', 'master')->value('id')]))
        ->assertSessionHasNoErrors();

    expect(Menu::where('tag', 'reports')->sole())
        ->title_en->toBe('Reports')
        ->is_enabled->toBeTrue()
        ->and(AuditLog::where('action', 'menu.created')->exists())->toBeTrue();
});

test('the sidebar shows enabled menus the user may read, in their language', function () {
    $staff = User::factory()->create();
    $role = AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);
    $role->syncPermissions(['r-dashboards', 'r-masters', 'r-study-programs']);
    $staff->assignRole($role);

    $this->actingAs($staff)
        ->withUnencryptedCookie('locale', 'en')
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.0.title', 'Dashboard')
            ->where('navigation.1.title', 'Master Data')
            ->where('navigation.1.children', [[
                'title' => 'Study Programs',
                'href' => '/admin/study-programs',
                'icon' => 'Building2',
                'tag' => 'study-programs',
            ]]));

    Menu::where('tag', 'study-programs')->update(['is_enabled' => false]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation', fn ($navigation) => collect($navigation)->pluck('tag')->all() === ['dashboard']));
});

test('editing a menu cannot nest a menu that has submenus', function () {
    $master = Menu::where('tag', 'master')->sole();
    $system = Menu::where('tag', 'system')->sole();

    $this->actingAs($this->admin)
        ->put(route('admin.menus.update', $master), menuPayload([
            'title' => $master->title, 'title_en' => $master->title_en, 'url' => null,
            'tag' => 'master', 'permission' => 'masters', 'parent_id' => $system->id,
        ]))
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($this->admin)
        ->put(route('admin.menus.update', $master), menuPayload([
            'title' => 'Master', 'title_en' => 'Master', 'url' => null,
            'tag' => 'master', 'permission' => 'masters', 'icon' => 'Layers',
        ]))
        ->assertSessionHasNoErrors();

    expect($master->fresh()->title)->toBe('Master');
});

test('deleting a parent menu deletes its submenus', function () {
    $master = Menu::where('tag', 'master')->sole();

    $this->actingAs($this->admin)
        ->delete(route('admin.menus.destroy-many'), ['ids' => [$master->id, Menu::where('tag', 'users')->value('id')]])
        ->assertSessionHasNoErrors();

    expect(Menu::where('tag', 'master')->exists())->toBeFalse()
        ->and(Menu::where('tag', 'roles')->exists())->toBeFalse();
});

test('roles without menu permissions cannot manage menus', function () {
    $this->actingAs(userWithRole(Role::Dosen))
        ->post(route('admin.menus.store'), menuPayload())
        ->assertForbidden();
});

test('a student sees their final work named after their level, with their pages directly in the sidebar', function (string $level, string $title) {
    $student = studentAccount();
    $student->student->studyProgram->update(['level' => EducationLevel::from($level)]);

    $this->actingAs($student)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workTitle', $title)
            ->where('navigation', fn ($navigation) => collect($navigation)->pluck('tag')->contains('title-submission')
                && collect($navigation)->every(fn ($item) => $item['children'] === [])));

    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('workTitle', null));
})->with([
    'D3 final project' => ['D3', 'Tugas Akhir'],
    'S1 skripsi' => ['S1', 'Skripsi'],
]);

test('the scoring menus start switched on because the panel scores in SINTASI', function () {
    expect(Menu::whereIn('tag', ['assessments', 'rubrics'])->pluck('is_enabled')->all())->toBe([true, true])
        ->and(Menu::where('tag', 'examination-results')->value('is_enabled'))->toBeTrue();
});

test('examination menus sit in their own lecturer group, apart from supervision', function () {
    $examination = Menu::where('tag', 'lecturer-examination')->sole();
    $supervision = Menu::where('tag', 'lecturer-supervision')->sole();

    expect(Menu::whereIn('tag', ['my-schedules', 'assessments'])->pluck('parent_id')->unique()->all())->toBe([$examination->id])
        ->and(Menu::where('tag', 'approval-requests')->value('parent_id'))->toBe($supervision->id)
        ->and($examination->sort_order)->toBe($supervision->sort_order + 1)
        ->and(userWithRole(Role::Dosen)->can('r-lecturer-examinations'))->toBeTrue();
});
