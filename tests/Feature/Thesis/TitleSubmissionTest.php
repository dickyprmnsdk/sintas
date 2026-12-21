<?php

use App\Enums\FinancialStatus;
use App\Enums\TitleSubmissionStatus;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Three alternative titles; `$firstTitle` replaces the first one.
 *
 * @return array{titles: list<array{title: string, summary: string}>}
 */
function validTitlePayload(?string $firstTitle = null): array
{
    $titles = [
        $firstTitle ?? 'Pengaruh Literasi Keuangan terhadap Keputusan Investasi Mahasiswa',
        'Analisis Kinerja Keuangan Bank Umum Syariah di Indonesia',
        'Strategi Pemasaran Digital UMKM Batik di Kabupaten Bogor',
    ];

    return [
        'titles' => array_map(fn (string $title): array => [
            'title' => $title,
            'summary' => str_repeat('Penelitian ini mengkaji topik yang diusulkan. ', 3),
        ], $titles),
    ];
}

test('an eligible student submits three titles with the eligibility used', function () {
    $user = studentAccount();

    $this->actingAs($user)
        ->post(route('mahasiswa.title.store'), validTitlePayload())
        ->assertRedirect(route('mahasiswa.title.show'));

    $submission = TitleSubmission::sole();
    $thesis = $submission->thesis;

    expect($submission->status)->toBe(TitleSubmissionStatus::Submitted)
        ->and($submission->eligibility['status'])->toBe('eligible')
        ->and($submission->requirement_rule_version_id)->not->toBeNull()
        ->and($submission->academic_snapshot_id)->toBe($user->student->latestAcademicSnapshot->id)
        ->and($thesis->student_id)->toBe($user->student->id)
        ->and($thesis->active_student_id)->toBe($user->student->id)
        ->and($thesis->title)->toBeNull()
        ->and($submission->options->pluck('title')->all())->toBe(array_column(validTitlePayload()['titles'], 'title'))
        ->and($submission->options->pluck('position')->all())->toBe([1, 2, 3]);
});

test('an ineligible student cannot submit, even with a direct request', function () {
    $this->actingAs(studentAccount(['financial_status' => FinancialStatus::Outstanding]))
        ->post(route('mahasiswa.title.store'), validTitlePayload())
        ->assertForbidden();

    $this->assertDatabaseCount('title_submissions', 0);
    $this->assertDatabaseCount('theses', 0);
});

test('a second title cannot be submitted while one is waiting', function () {
    $user = studentAccount();

    $this->actingAs($user)->post(route('mahasiswa.title.store'), validTitlePayload());
    $this->actingAs($user)
        ->post(route('mahasiswa.title.store'), validTitlePayload('Judul Kedua yang Diajukan Bersamaan'))
        ->assertSessionHasErrors(['titles' => __('validation.custom.title_pending')]);

    $this->assertDatabaseCount('title_submissions', 1);
});

test('after a revision request the student resubmits and the history is kept', function () {
    $user = studentAccount();
    $this->actingAs($user)->post(route('mahasiswa.title.store'), validTitlePayload());
    TitleSubmission::sole()->update(['status' => TitleSubmissionStatus::RevisionRequested, 'decision_notes' => 'Persempit objek penelitian.']);

    $this->actingAs($user)
        ->post(route('mahasiswa.title.store'), validTitlePayload('Pengaruh Literasi Keuangan terhadap Investasi Saham Mahasiswa STIE'))
        ->assertSessionHasNoErrors();

    expect(Thesis::count())->toBe(1)
        ->and(TitleSubmission::orderBy('id')->pluck('status')->all())
        ->toBe([TitleSubmissionStatus::RevisionRequested, TitleSubmissionStatus::Submitted]);

    $this->actingAs($user)
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmit', false)
            ->has('submissions', 2)
            ->where('submissions.1.decision_notes', 'Persempit objek penelitian.'));
});

test('no new title can be submitted once one is approved', function () {
    $user = studentAccount();
    Thesis::factory()->withApprovedTitle()->create(['student_id' => $user->student->id]);

    $this->actingAs($user)
        ->post(route('mahasiswa.title.store'), validTitlePayload())
        ->assertSessionHasErrors(['titles' => __('validation.custom.title_already_approved', ['work' => 'skripsi'])]);
});

test('each title and summary must be long enough', function () {
    $payload = validTitlePayload();
    $payload['titles'][1] = ['title' => 'Pendek', 'summary' => 'Terlalu singkat'];

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasErrors(['titles.1.title', 'titles.1.summary']);

    $this->assertDatabaseCount('title_submissions', 0);
});

test('only the first title is required and blank options are not stored', function () {
    $payload = validTitlePayload();
    $payload['titles'][1] = ['title' => '', 'summary' => ''];

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasNoErrors();

    $options = TitleSubmission::sole()->options;

    expect($options->pluck('title')->all())->toBe([$payload['titles'][0]['title'], $payload['titles'][2]['title']])
        ->and($options->pluck('position')->all())->toBe([1, 2]);
});

test('the first title cannot be left blank', function () {
    $payload = validTitlePayload();
    $payload['titles'][0] = ['title' => '', 'summary' => ''];

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasErrors(['titles.0.title', 'titles.0.summary']);

    $this->assertDatabaseCount('title_submissions', 0);
});

test('an optional title and its summary must be filled together', function () {
    $payload = validTitlePayload();
    $payload['titles'][1]['summary'] = '';
    $payload['titles'][2]['title'] = '';

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasErrors(['titles.1.summary', 'titles.2.title']);

    $this->assertDatabaseCount('title_submissions', 0);
});

test('no more than three titles can be proposed', function () {
    $payload = validTitlePayload();
    $payload['titles'][] = ['title' => 'Usulan Judul Keempat yang Berlebih', 'summary' => $payload['titles'][0]['summary']];

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasErrors(['titles' => __('validation.custom.title_options_max', ['count' => 3])]);

    $this->assertDatabaseCount('title_submissions', 0);
});

test('the proposed titles must differ from each other', function () {
    $payload = validTitlePayload();
    $payload['titles'][2]['title'] = mb_strtoupper($payload['titles'][0]['title']);

    $this->actingAs(studentAccount())
        ->post(route('mahasiswa.title.store'), $payload)
        ->assertSessionHasErrors(['titles.2.title' => __('validation.custom.title_options_distinct')]);
});
