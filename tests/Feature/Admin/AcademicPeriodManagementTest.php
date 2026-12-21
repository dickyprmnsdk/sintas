<?php

use App\Enums\Role;
use App\Models\AcademicPeriod;

test('non administrators cannot manage academic periods', function () {
    $this->actingAs(userWithRole(Role::Sekprodi))
        ->get(route('admin.academic-periods.index'))
        ->assertForbidden();
});

test('administrators can create an academic period', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.academic-periods.index'))
        ->post(route('admin.academic-periods.store'), [
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-02-28',
        ])
        ->assertRedirect(route('admin.academic-periods.index'));

    $period = AcademicPeriod::sole();

    expect($period->code)->toBe('20261')
        ->and($period->is_active)->toBeFalse();
});

test('an academic period must end after it starts', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.academic-periods.store'), [
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-08-01',
        ])
        ->assertSessionHasErrors('ends_on');

    $this->assertDatabaseCount('academic_periods', 0);
});

test('activating a period deactivates the previously active one', function () {
    $previous = AcademicPeriod::factory()->active()->create();
    $next = AcademicPeriod::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.academic-periods.index'))
        ->post(route('admin.academic-periods.activate', $next))
        ->assertRedirect(route('admin.academic-periods.index'));

    expect($next->refresh()->is_active)->toBeTrue()
        ->and($previous->refresh()->is_active)->toBeFalse();
});
