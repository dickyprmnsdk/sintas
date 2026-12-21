<?php

use App\Enums\ApprovalType;
use App\Enums\Role;
use App\Enums\WorkflowStatus;
use App\Models\TitleSubmission;
use App\Models\User;
use App\Models\Workflow;
use App\Services\Workflow\WorkflowEngine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  list<array{0: ApprovalType, 1: list<User>}>  $steps
 */
function workflowWithSteps(array $steps): Workflow
{
    $workflow = Workflow::factory()->create();

    foreach ($steps as $index => [$type, $approvers]) {
        $workflow->steps()->create(['name' => 'Langkah '.($index + 1), 'order' => $index + 1, 'approval_type' => $type])
            ->approvers()->sync(array_map(fn (User $user): int => $user->id, $approvers));
    }

    return $workflow;
}

test('administrators create a workflow with ordered steps and approvers', function () {
    $admin = userWithRole(Role::Admin);
    [$first, $second] = [userWithRole(Role::Dosen), userWithRole(Role::Sekprodi)];

    $this->actingAs($admin)
        ->get(route('admin.workflows.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/workflows/form')
            ->where('subjects', ['title-submission'])
            ->where('approvers', fn ($approvers) => collect($approvers)->pluck('id')->contains($first->id)));

    $this->actingAs($admin)
        ->post(route('admin.workflows.store'), [
            'name' => 'Verifikasi judul',
            'subject' => 'title-submission',
            'is_active' => true,
            'steps' => [
                ['name' => 'Sekprodi', 'approval_type' => 'any', 'approvers' => [$second->id]],
                ['name' => 'Dosen', 'approval_type' => 'all', 'approvers' => [$first->id, $second->id]],
            ],
        ])
        ->assertRedirect(route('admin.workflows.index'))
        ->assertSessionHasNoErrors();

    $workflow = Workflow::with('steps.approvers')->sole();

    expect($workflow->steps->pluck('name')->all())->toBe(['Sekprodi', 'Dosen'])
        ->and($workflow->steps[1]->approval_type)->toBe(ApprovalType::All)
        ->and($workflow->steps[1]->approvers->pluck('id')->sort()->values()->all())->toBe(collect([$first->id, $second->id])->sort()->values()->all());
});

test('a workflow needs a known subject and approvers on every step', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.workflows.store'), [
            'name' => 'Alur',
            'subject' => 'App\\Models\\User',
            'steps' => [['name' => 'Satu', 'approval_type' => 'any', 'approvers' => []]],
        ])
        ->assertSessionHasErrors(['subject', 'steps.0.approvers']);
});

test('an any-step moves on after one approval and an all-step waits for everyone', function () {
    [$sekprodi, $dosenA, $dosenB] = [User::factory()->create(), User::factory()->create(), User::factory()->create()];
    workflowWithSteps([[ApprovalType::Any, [$sekprodi]], [ApprovalType::All, [$dosenA, $dosenB]]]);
    $engine = app(WorkflowEngine::class);

    $approval = $engine->start(TitleSubmission::factory()->create(), 'title-submission');
    $engine->approve($approval, $sekprodi);
    $approval->refresh();

    expect($approval->currentStep->name)->toBe('Langkah 2');

    $engine->approve($approval, $dosenA);

    expect($approval->refresh()->status)->toBe(WorkflowStatus::Pending);

    $engine->approve($approval, $dosenB);

    expect($approval->refresh())
        ->status->toBe(WorkflowStatus::Approved)
        ->current_step_id->toBeNull()
        ->and($approval->logs)->toHaveCount(3);
});

test('only current approvers act, once, and a rejection ends the flow', function () {
    [$approver, $outsider] = [User::factory()->create(), User::factory()->create()];
    workflowWithSteps([[ApprovalType::All, [$approver, User::factory()->create()]]]);
    $engine = app(WorkflowEngine::class);
    $approval = $engine->start(TitleSubmission::factory()->create(), 'title-submission');

    expect(fn () => $engine->approve($approval, $outsider))->toThrow(AuthorizationException::class);

    $engine->approve($approval, $approver);

    expect(fn () => $engine->approve($approval, $approver))->toThrow(AuthorizationException::class);

    $rejecter = $approval->currentStep->approvers()->whereKeyNot($approver->id)->first();
    $engine->reject($approval, $rejecter, 'Berkas belum lengkap.');

    expect($approval->refresh()->status)->toBe(WorkflowStatus::Rejected)
        ->and(fn () => $engine->approve($approval, $rejecter))->toThrow(ValidationException::class);
});

test('a workflow with approvals keeps its steps and cannot be deleted', function () {
    $admin = userWithRole(Role::Admin);
    $approver = User::factory()->create();
    $workflow = workflowWithSteps([[ApprovalType::Any, [$approver]]]);
    app(WorkflowEngine::class)->start(TitleSubmission::factory()->create(), 'title-submission');

    $this->actingAs($admin)
        ->put(route('admin.workflows.update', $workflow), [
            'name' => 'Nama baru',
            'subject' => 'title-submission',
            'is_active' => false,
            'steps' => [['name' => 'Diubah', 'approval_type' => 'any', 'approvers' => [$approver->id]]],
        ])
        ->assertSessionHasErrors(['steps' => __('validation.custom.workflow_in_use')]);

    $this->actingAs($admin)
        ->put(route('admin.workflows.update', $workflow), [
            'name' => 'Nama baru',
            'subject' => 'title-submission',
            'is_active' => false,
            'steps' => [['name' => 'Langkah 1', 'approval_type' => 'any', 'approvers' => [$approver->id]]],
        ])
        ->assertSessionHasNoErrors();

    expect($workflow->fresh())->name->toBe('Nama baru')->is_active->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.workflows.destroy', $workflow))
        ->assertSessionHasErrors('ids');

    expect(Workflow::whereKey($workflow->id)->exists())->toBeTrue();
});

test('no approval starts when the subject has no active workflow', function () {
    Workflow::factory()->create(['is_active' => false]);

    expect(app(WorkflowEngine::class)->start(TitleSubmission::factory()->create(), 'title-submission'))->toBeNull();
});

test('roles without the workflows feature cannot manage workflows', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.workflows.index'))
        ->assertForbidden();
});
