<?php

use App\Enums\Role;
use App\Enums\TitleSubmissionStatus;
use App\Models\StudyProgram;
use App\Models\TitleSubmission;
use Inertia\Testing\AssertableInertia as Assert;

function pendingSubmission(): TitleSubmission
{
    return TitleSubmission::factory()->create();
}

test('a kaprodi sees pending titles of their own program only', function () {
    $own = pendingSubmission();
    pendingSubmission();

    $this->actingAs(kaprodiFor($own->thesis->study_program_id))
        ->get(route('prodi.title-submissions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('prodi/title-submissions/index')
            ->has('submissions.data', 1)
            ->where('submissions.data.0.id', $own->id)
            ->has('submissions.data.0.options', 3)
            ->where('filters.status', 'submitted'));
});

test('approving sets the chosen title as the thesis title', function () {
    $submission = pendingSubmission();
    $kaprodi = kaprodiFor($submission->thesis->study_program_id);
    $chosen = $submission->options[1];

    $this->actingAs($kaprodi)
        ->from(route('prodi.title-submissions.index'))
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'approved', 'option_id' => $chosen->id])
        ->assertRedirect(route('prodi.title-submissions.index'))
        ->assertInertiaFlash('toast.message', 'toast.titleDecision.approved');

    $submission->refresh();

    expect($submission->status)->toBe(TitleSubmissionStatus::Approved)
        ->and($submission->decided_by)->toBe($kaprodi->id)
        ->and($submission->selected_option_id)->toBe($chosen->id)
        ->and($submission->thesis->title)->toBe($chosen->title)
        ->and($submission->thesis->title_approved_at)->not->toBeNull();
});

test('approving requires choosing one of this submission titles', function () {
    $submission = pendingSubmission();
    $otherOption = pendingSubmission()->options[0];
    $kaprodi = kaprodiFor($submission->thesis->study_program_id);

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'approved'])
        ->assertSessionHasErrors(['option_id' => __('validation.custom.title_option_required')]);

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'approved', 'option_id' => $otherOption->id])
        ->assertSessionHasErrors(['option_id' => __('validation.custom.title_option_required')]);

    expect($submission->refresh()->status)->toBe(TitleSubmissionStatus::Submitted)
        ->and($submission->thesis->title)->toBeNull();
});

test('requesting a revision or rejecting requires notes', function (string $decision) {
    $submission = pendingSubmission();

    $this->actingAs(kaprodiFor($submission->thesis->study_program_id))
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => $decision, 'notes' => ''])
        ->assertSessionHasErrors(['notes' => __('validation.custom.decision_notes_required')]);

    expect($submission->refresh()->status)->toBe(TitleSubmissionStatus::Submitted);
})->with(['revision_requested', 'rejected']);

test('a rejection keeps the thesis without a title', function () {
    $submission = pendingSubmission();

    $this->actingAs(kaprodiFor($submission->thesis->study_program_id))
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'rejected', 'notes' => 'Topik di luar bidang prodi.']);

    $submission->refresh();

    expect($submission->status)->toBe(TitleSubmissionStatus::Rejected)
        ->and($submission->decision_notes)->toBe('Topik di luar bidang prodi.')
        ->and($submission->selected_option_id)->toBeNull()
        ->and($submission->thesis->title)->toBeNull();
});

test('a kaprodi cannot decide titles of another program', function () {
    $submission = pendingSubmission();

    $this->actingAs(kaprodiFor(StudyProgram::factory()->create()->id))
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'approved', 'option_id' => $submission->options[0]->id])
        ->assertForbidden();

    expect($submission->refresh()->status)->toBe(TitleSubmissionStatus::Submitted);
});

test('a decided title cannot be decided again', function () {
    $submission = TitleSubmission::factory()->create(['status' => TitleSubmissionStatus::Rejected]);

    $this->actingAs(kaprodiFor($submission->thesis->study_program_id))
        ->post(route('prodi.title-submissions.decide', $submission), ['decision' => 'approved'])
        ->assertForbidden();
});

test('roles without the decide permission cannot open title approval', function () {
    $this->actingAs(userWithRole(Role::Sekprodi))
        ->get(route('prodi.title-submissions.index'))
        ->assertForbidden();
});
