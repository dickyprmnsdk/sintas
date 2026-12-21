<?php

use App\Enums\Role;

test('role menus open only for the role they belong to', function (string $routeName, Role $allowed, Role $denied) {
    $this->actingAs(userWithRole($allowed))
        ->get(route($routeName))
        ->assertOk();

    $this->actingAs(userWithRole($denied))
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'sekprodi: yudisium' => ['prodi.yudisium.index', Role::Sekprodi, Role::Kaprodi],
    'sekprodi: graduation decisions' => ['prodi.graduation-decisions.index', Role::Sekprodi, Role::Mahasiswa],
    'mahasiswa: revision' => ['mahasiswa.revision.show', Role::Mahasiswa, Role::Admin],
    'mahasiswa: yudisium' => ['mahasiswa.yudisium.show', Role::Mahasiswa, Role::Kaprodi],
]);

test('guests are sent to the login page from planned menus', function () {
    $this->get(route('mahasiswa.eligibility.show'))->assertRedirect(route('login'));
});
