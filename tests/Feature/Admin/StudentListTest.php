<?php

use App\Enums\FinancialStatus;
use App\Enums\Role;
use App\Models\AcademicSnapshot;
use App\Models\Student;
use Inertia\Testing\AssertableInertia as Assert;

test('non administrators cannot view the student list', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.students.index'))
        ->assertForbidden();
});

test('students are listed with their latest academic data', function () {
    $student = Student::factory()->create(['nim' => '2021010001', 'name' => 'Andi Saputra']);
    AcademicSnapshot::factory()->for($student)->create(['gpa' => 3.10, 'synced_at' => now()->subDay()]);
    AcademicSnapshot::factory()->for($student)->create([
        'gpa' => 3.45,
        'financial_status' => FinancialStatus::Outstanding,
        'synced_at' => now(),
    ]);

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.students.index', ['search' => 'andi']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/index')
            ->has('students.data', 1)
            ->where('students.data.0.nim', '2021010001')
            ->where('students.data.0.snapshot.gpa', '3.45')
            ->where('students.data.0.snapshot.financial_status', 'outstanding'));
});

test('students without academic data are shown without a snapshot', function () {
    Student::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.students.index'))
        ->assertInertia(fn (Assert $page) => $page->where('students.data.0.snapshot', null));
});
