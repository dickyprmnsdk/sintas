<?php

use App\Enums\FinancialStatus;
use App\Enums\Role;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

test('students see their own requirement checklist', function () {
    $user = studentAccount(['financial_status' => FinancialStatus::Outstanding]);

    $this->actingAs($user)
        ->get(route('mahasiswa.eligibility.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mahasiswa/eligibility')
            ->where('student.nim', $user->student->nim)
            ->where('eligibility.status', 'not_eligible')
            ->where('eligibility.items.2.requirement', 'financial')
            ->where('eligibility.items.2.status', 'failed'));
});

test('the title submission page is locked for students who are not eligible', function () {
    $this->actingAs(studentAccount(['gpa' => 2.10]))
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mahasiswa/title-submission')
            ->where('canSubmit', false)
            ->where('eligibility.status', 'not_eligible'));
});

test('the title submission page opens for eligible students', function () {
    $this->actingAs(studentAccount())
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page->where('canSubmit', true));
});

test('the submit-title gate follows the server-side eligibility check', function () {
    $eligible = studentAccount();
    $ineligible = studentAccount(['financial_status' => FinancialStatus::Outstanding]);
    $unverified = studentAccount(['gpa' => null]);
    $lecturer = userWithRole(Role::Dosen);

    expect(Gate::forUser($eligible)->allows('submit-title'))->toBeTrue()
        ->and(Gate::forUser($ineligible)->allows('submit-title'))->toBeFalse()
        ->and(Gate::forUser($unverified)->allows('submit-title'))->toBeFalse()
        ->and(Gate::forUser($lecturer)->allows('submit-title'))->toBeFalse();
});

test('other roles cannot open the student eligibility page', function () {
    $this->actingAs(userWithRole(Role::Dosen))
        ->get(route('mahasiswa.eligibility.show'))
        ->assertForbidden();
});
