<?php

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Models\ActivityPeriod;
use App\Models\DocumentVersion;
use App\Models\Registration;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\Thesis;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

function finalDefenseResult(Thesis $thesis, ExaminationOutcome $outcome): void
{
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $registration = Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $rubric = RubricVersion::query()->create(['type' => ApprovalStage::FinalDefense, 'version' => 1, 'passing_score' => 70]);
    $schedule = Schedule::factory()->create(['registration_id' => $registration->id, 'rubric_version_id' => $rubric->id, 'published_at' => now()]);

    $schedule->result()->create([
        'rubric_version_id' => $rubric->id,
        'final_score' => 78,
        'outcome' => $outcome,
        'notes' => 'Perbaiki bab 4 dan daftar pustaka.',
        'finalized_at' => now(),
    ]);
}

test('a revision is approved by both supervisors only after passing with revision', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), [
        'stage' => 'revision',
        'topic' => 'Revisi bab 4',
        'file' => UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $version = DocumentVersion::sole();
    $approve = fn ($supervisor, $conversation) => $this->actingAs($supervisor)
        ->post(route('supervision.approvals.store', $conversation), ['stage' => 'revision', 'document_version_id' => $version->id]);

    $approve($supervisor1, $conversation1)->assertSessionHasErrors('stage');

    finalDefenseResult($thesis, ExaminationOutcome::PassedWithRevision);

    $this->actingAs($student)
        ->get(route('mahasiswa.revision.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mahasiswa/revision')
            ->where('result.notes', 'Perbaiki bab 4 dan daftar pustaka.')
            ->where('approval.complete', false)
            ->where('isComplete', false));

    $approve($supervisor1, $conversation1)->assertSessionHasNoErrors();

    expect($thesis->fresh()->hasCompletedFinalDefense())->toBeFalse();

    $approve($supervisor2, $conversation2)->assertSessionHasNoErrors();

    expect($thesis->fresh()->hasCompletedFinalDefense())->toBeTrue()
        ->and($student->notifications()->get()->pluck('data.message'))->toContain('revisionCompleted');
});

test('a plain pass completes the final defense and a failure does not', function () {
    ['thesis' => $thesis] = supervisedThesis();

    finalDefenseResult($thesis, ExaminationOutcome::Failed);
    expect($thesis->hasCompletedFinalDefense())->toBeFalse();

    ['thesis' => $passed] = supervisedThesis();

    finalDefenseResult($passed, ExaminationOutcome::Passed);
    expect($passed->hasCompletedFinalDefense())->toBeTrue()
        ->and($passed->revisionResult())->toBeNull();
});
