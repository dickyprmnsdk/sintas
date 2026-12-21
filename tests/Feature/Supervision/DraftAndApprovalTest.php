<?php

use App\Enums\ApprovalStage;
use App\Enums\DraftReviewStatus;
use App\Enums\EducationLevel;
use App\Enums\ExaminationOutcome;
use App\Enums\MessageType;
use App\Enums\Role;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use App\Models\Message;
use App\Models\StageApproval;
use App\Services\Supervision\StageApprovalStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function draftPayload(array $overrides = []): array
{
    return [
        'stage' => 'proposal',
        'topic' => 'Bab 1 Pendahuluan',
        'file' => UploadedFile::fake()->create('bab1.pdf', 200, 'application/pdf'),
        'notes' => 'Mohon diperiksa, Pak.',
        ...$overrides,
    ];
}

test('uploading the same draft topic again creates a new version', function () {
    ['student' => $student, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload())->assertSessionHasNoErrors();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload())->assertSessionHasNoErrors();

    expect(DocumentVersion::orderBy('version')->pluck('version')->all())->toBe([1, 2])
        ->and(Message::where('type', MessageType::Draft)->count())->toBe(2);

    Storage::disk('local')->assertExists(DocumentVersion::first()->file_path);
});

test('both supervisors can download drafts but other lecturers cannot', function () {
    ['student' => $student, 'supervisor2' => $supervisor2, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    $version = DocumentVersion::sole();

    $this->actingAs($supervisor2)->get(route('supervision.files.document', $version))->assertOk();
    $this->actingAs(userWithRole(Role::Dosen))->get(route('supervision.files.document', $version))->assertForbidden();
});

test('only the student uploads drafts and only allowed draft types', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($supervisor1)
        ->post(route('supervision.drafts.store', $conversation1), draftPayload())
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('supervision.drafts.store', $conversation1), draftPayload(['file' => UploadedFile::fake()->image('foto.png')]))
        ->assertSessionHasErrors('file');

    expect(DocumentVersion::count())->toBe(0);
});

test('a supervisor reviews a draft once, with notes when requesting revisions', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'conversation1' => $conversation1] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    $version = DocumentVersion::sole();
    $reviewUrl = route('supervision.drafts.review', [$conversation1, $version]);

    $this->actingAs($supervisor1)->post($reviewUrl, ['status' => 'revision_requested', 'notes' => ''])
        ->assertSessionHasErrors(['notes' => __('validation.custom.review_notes_required')]);

    $this->actingAs($supervisor2)->post($reviewUrl, ['status' => 'approved'])->assertForbidden();

    $this->actingAs($supervisor1)->post($reviewUrl, ['status' => 'revision_requested', 'notes' => 'Perbaiki latar belakang.'])
        ->assertSessionHasNoErrors();
    $this->actingAs($supervisor1)->post($reviewUrl, ['status' => 'approved'])->assertForbidden();

    expect(DraftReview::sole()->status)->toBe(DraftReviewStatus::RevisionRequested)
        ->and(Message::where('type', MessageType::DraftReview)->count())->toBe(1);
});

test('a stage is complete only when both supervisors approve the same draft version', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    [$version1, $version2] = DocumentVersion::orderBy('version')->get();
    $status = app(StageApprovalStatus::class);

    $approve = fn ($user, $conversation, $version) => $this->actingAs($user)
        ->post(route('supervision.approvals.store', $conversation), ['stage' => 'proposal_seminar', 'document_version_id' => $version->id])
        ->assertSessionHasNoErrors();

    $approve($supervisor1, $conversation1, $version1);
    expect($status->isComplete($thesis, ApprovalStage::ProposalSeminar))->toBeFalse();

    $approve($supervisor2, $conversation2, $version2);
    expect($status->isComplete($thesis, ApprovalStage::ProposalSeminar))->toBeFalse()
        ->and($status->summary($thesis, ApprovalStage::ProposalSeminar)['same_version'])->toBeFalse();

    $approve($supervisor2, $conversation2, $version1);
    expect($status->isComplete($thesis, ApprovalStage::ProposalSeminar))->toBeTrue()
        ->and(StageApproval::active()->count())->toBe(2)
        ->and(StageApproval::whereNotNull('revoked_at')->count())->toBe(1);
});

test('students cannot give approvals and drafts of another thesis are refused', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();
    $foreignVersion = DocumentVersion::factory()->create();

    $this->actingAs($student)
        ->post(route('supervision.approvals.store', $conversation1), ['stage' => 'final_defense', 'document_version_id' => $foreignVersion->id])
        ->assertForbidden();

    $this->actingAs($supervisor1)
        ->post(route('supervision.approvals.store', $conversation1), ['stage' => 'final_defense', 'document_version_id' => $foreignVersion->id])
        ->assertSessionHasErrors('document_version_id');

    expect(StageApproval::count())->toBe(0);
});

test('D3 theses have no proposal seminar approval', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis(EducationLevel::D3);
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload(['stage' => 'thesis']))->assertSessionHasNoErrors();

    $this->actingAs($supervisor1)
        ->post(route('supervision.approvals.store', $conversation1), ['stage' => 'proposal_seminar', 'document_version_id' => DocumentVersion::sole()->id])
        ->assertSessionHasErrors('stage');

    $this->actingAs($student)
        ->post(route('supervision.drafts.store', $conversation1), draftPayload(['stage' => 'proposal']))
        ->assertSessionHasErrors('stage');
});

test('the final defense is approved only after the proposal seminar is passed', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'thesis' => $thesis, 'conversation1' => $conversation1] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload(['stage' => 'thesis']))->assertSessionHasNoErrors();
    $payload = ['stage' => 'final_defense', 'document_version_id' => DocumentVersion::sole()->id];

    $this->actingAs($supervisor1)->get(route('dosen.conversations.index', ['conversation' => $conversation1->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.approval_stages', ['proposal_seminar'])
            ->where('selected.approvals.1.locked', true));
    $this->actingAs($supervisor1)->post(route('supervision.approvals.store', $conversation1), $payload)->assertSessionHasErrors('stage');

    proposalSeminarResult($thesis, ExaminationOutcome::Failed);
    $this->actingAs($supervisor1)->post(route('supervision.approvals.store', $conversation1), $payload)->assertSessionHasErrors('stage');

    proposalSeminarResult($thesis);
    $this->actingAs($supervisor1)->post(route('supervision.approvals.store', $conversation1), $payload)->assertSessionHasNoErrors();

    expect(StageApproval::sole()->stage)->toBe(ApprovalStage::FinalDefense);
});

test('a student withdraws a mistaken draft and the next upload reuses its version number', function () {
    ['student' => $student, 'conversation1' => $conversation1] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    [$version1, $version2] = DocumentVersion::orderBy('version')->get();

    $this->actingAs($student)
        ->get(route('mahasiswa.documents.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('documents.data.0.can_delete', true)
            ->where('documents.data.1.can_delete', false));

    $this->actingAs($student)->delete(route('supervision.drafts.destroy', $version1))->assertForbidden();
    $this->actingAs($student)->delete(route('supervision.drafts.destroy', $version2))->assertRedirect();

    Storage::disk('local')->assertMissing($version2->file_path);
    expect(DocumentVersion::pluck('version')->all())->toBe([1])
        ->and(Message::where('type', MessageType::Draft)->count())->toBe(1);

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());

    expect(DocumentVersion::orderBy('version')->pluck('version')->all())->toBe([1, 2]);
});

test('withdrawing the only draft removes the document so the next upload is version 1 again', function () {
    ['student' => $student, 'conversation1' => $conversation1] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());

    $this->actingAs($student)
        ->get(route('mahasiswa.supervision.show', ['conversation' => $conversation1->id]))
        ->assertInertia(fn (Assert $page) => $page->where('selected.messages.0.draft.can_delete', true));

    $this->actingAs($student)->delete(route('supervision.drafts.destroy', DocumentVersion::sole()))->assertRedirect();
    expect(DocumentVersion::count())->toBe(0);

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());

    expect(DocumentVersion::sole()->version)->toBe(1);
});

test('a reviewed or approved draft and other people cannot withdraw a draft', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload());
    $version = DocumentVersion::sole();

    $this->actingAs($supervisor1)->delete(route('supervision.drafts.destroy', $version))->assertForbidden();

    $this->actingAs($supervisor1)->post(route('supervision.drafts.review', [$conversation1, $version]), ['status' => 'approved']);
    $this->actingAs($student)->delete(route('supervision.drafts.destroy', $version))->assertForbidden();

    expect(DocumentVersion::count())->toBe(1);
    Storage::disk('local')->assertExists($version->file_path);
});

test('a draft can carry optional presentation slides that both supervisors download', function () {
    ['student' => $student, 'supervisor2' => $supervisor2, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)
        ->post(route('supervision.drafts.store', $conversation1), draftPayload(['presentation' => UploadedFile::fake()->create('foto.png', 50, 'image/png')]))
        ->assertSessionHasErrors('presentation');

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), draftPayload())->assertSessionHasNoErrors();
    $this->actingAs($student)
        ->post(route('supervision.drafts.store', $conversation1), draftPayload(['presentation' => UploadedFile::fake()->create('slide-bab1.pptx', 300, 'application/vnd.openxmlformats-officedocument.presentationml.presentation')]))
        ->assertSessionHasNoErrors();

    [$withoutSlides, $withSlides] = DocumentVersion::orderBy('version')->get();
    expect($withoutSlides->presentation_path)->toBeNull()
        ->and($withSlides->presentation_name)->toBe('slide-bab1.pptx');

    $this->actingAs($supervisor2)->get(route('supervision.files.presentation', $withSlides))->assertOk();
    $this->actingAs(userWithRole(Role::Dosen))->get(route('supervision.files.presentation', $withSlides))->assertForbidden();
    $this->actingAs($supervisor2)->get(route('supervision.files.presentation', $withoutSlides))->assertNotFound();

    $this->actingAs($student)->delete(route('supervision.drafts.destroy', $withSlides))->assertRedirect();
    Storage::disk('local')->assertMissing($withSlides->presentation_path);
});
