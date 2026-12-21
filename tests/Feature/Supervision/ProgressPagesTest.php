<?php

use App\Enums\Role;
use App\Models\DocumentVersion;
use App\Models\Message;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * @return array<string, mixed>
 */
function progressDraft(string $topic = 'Bab 1 Pendahuluan'): array
{
    return [
        'stage' => 'proposal',
        'topic' => $topic,
        'file' => UploadedFile::fake()->create('bab1.pdf', 200, 'application/pdf'),
    ];
}

test('a lecturer sees the newest drafts they have not reviewed yet', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), progressDraft());
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), progressDraft());
    $latest = DocumentVersion::where('version', 2)->sole();

    $this->actingAs($supervisor1)
        ->get(route('dosen.approval-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dosen/approval-requests/index')
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $latest->id)
            ->where('requests.data.0.version', 2)
            ->where('requests.data.0.position', 1)
            ->where('requests.data.0.conversation_id', $conversation1->id));

    $this->actingAs($supervisor1)->post(route('supervision.drafts.review', [$conversation1, $latest]), ['status' => 'approved']);

    $this->actingAs($supervisor1)
        ->get(route('dosen.approval-requests.index'))
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 0));

    $this->actingAs($supervisor2)
        ->get(route('dosen.approval-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.conversation_id', $conversation2->id));
});

test('students see only their own drafts with each supervisor review', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();
    ['student' => $otherStudent, 'conversation1' => $otherConversation] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), progressDraft());
    $this->actingAs($otherStudent)->post(route('supervision.drafts.store', $otherConversation), progressDraft('Bab 2'));
    $version = DocumentVersion::whereHas('document', fn ($query) => $query->where('topic', 'Bab 1 Pendahuluan'))->sole();
    $this->actingAs($supervisor1)->post(route('supervision.drafts.review', [$conversation1, $version]), ['status' => 'revision_requested', 'notes' => 'Perbaiki.']);

    $this->actingAs($student)
        ->get(route('mahasiswa.documents.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mahasiswa/documents/index')
            ->where('hasThesis', true)
            ->has('documents.data', 1)
            ->where('documents.data.0.topic', 'Bab 1 Pendahuluan')
            ->where('documents.data.0.reviews', [['position' => 1, 'status' => 'revision_requested']])
            ->where('documents.data.0.download_url', route('supervision.files.document', $version, absolute: false)));
});

test('the kaprodi monitors supervision activity without chat contents', function () {
    ['student' => $student, 'thesis' => $thesis, 'conversation1' => $conversation1] = supervisedThesis();
    supervisedThesis();
    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($student)->post(route('supervision.messages.store', $conversation1), ['body' => 'Pesan rahasia bimbingan']);
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), progressDraft());

    expect(Message::where('body', 'Pesan rahasia bimbingan')->exists())->toBeTrue();

    $response = $this->actingAs($kaprodi)->get(route('prodi.monitoring.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('prodi/monitoring/index')
        ->has('theses.data', 1)
        ->where('theses.data.0.id', $thesis->id)
        ->where('theses.data.0.supervisors.0.pending_reviews', 1)
        ->where('theses.data.0.supervisors.0.last_activity_at', fn ($value) => $value !== null)
        ->where('theses.data.0.supervisors.1.last_activity_at', null)
        ->where('theses.data.0.approvals.0.approved', 0));

    expect($response->getContent())->not->toContain('Pesan rahasia bimbingan');
});

test('the progress pages follow their feature permissions', function () {
    $this->actingAs(userWithRole(Role::Mahasiswa))->get(route('dosen.approval-requests.index'))->assertForbidden();
    $this->actingAs(userWithRole(Role::Dosen))->get(route('mahasiswa.documents.index'))->assertForbidden();
    $this->actingAs(userWithRole(Role::Dosen))->get(route('prodi.monitoring.index'))->assertForbidden();
});
