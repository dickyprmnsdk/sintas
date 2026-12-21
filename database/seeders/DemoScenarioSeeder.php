<?php

namespace Database\Seeders;

use App\Actions\Thesis\AssignExaminers;
use App\Actions\Thesis\AssignSupervisors;
use App\Enums\ApprovalStage;
use App\Enums\DocumentStage;
use App\Enums\DraftReviewStatus;
use App\Enums\ExaminationOutcome;
use App\Enums\MessageType;
use App\Enums\RegistrationStatus;
use App\Enums\SequenceReset;
use App\Enums\TitleSubmissionStatus;
use App\Models\ActivityPeriod;
use App\Models\Conversation;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use App\Models\GraduationDecision;
use App\Models\Lecturer;
use App\Models\NumberingSequence;
use App\Models\Registration;
use App\Models\Room;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\StageApproval;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\Thesis;
use App\Models\User;
use App\Services\Numbering\NumberGenerator;
use App\Services\Supervision\ConversationManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data that walks S1 Manajemen students through every stage, so each
 * page has something to show. Local development only; every demo account
 * used here signs in with the password "password".
 *
 * Students (NIM order, after the "Mahasiswa Demo" account):
 *  1. title submitted, waiting for the Kaprodi;
 *  2. supervised, chatting, newest proposal draft not reviewed yet;
 *  3. proposal approved by both supervisors, proposal-seminar registration waiting for verification;
 *  4. final defense scheduled (already started), two of four assessors scored;
 *  5. final defense passed with revision, revision approved by supervisor 1 only;
 *  6. passed, yudisium registration verified, graduation decree not published yet.
 */
class DemoScenarioSeeder extends Seeder
{
    private User $kaprodi;

    private User $sekprodi;

    /** @var array{supervisor1: Lecturer, supervisor2: Lecturer, examiner1: Lecturer, examiner2: Lecturer, seminarExaminer1: Lecturer, seminarExaminer2: Lecturer} */
    private array $lecturers;

    public function __construct(
        private readonly AssignSupervisors $assignSupervisors,
        private readonly AssignExaminers $assignExaminers,
        private readonly ConversationManager $conversations,
    ) {}

    public function run(): void
    {
        $program = StudyProgram::query()->where('code', 'S1-MNJ')->firstOrFail();
        $this->kaprodi = User::query()->where('email', 'kaprodi@sintesa.test')->firstOrFail();
        $this->sekprodi = User::query()->where('email', 'sekprodi@sintesa.test')->firstOrFail();

        $this->lecturers = [
            'supervisor1' => Lecturer::query()->where('nip', '199003032015013003')->firstOrFail(),
            'supervisor2' => Lecturer::query()->where('nip', '197804142003121004')->firstOrFail(),
            'examiner1' => Lecturer::query()->where('nip', '198502022010012002')->firstOrFail(),
            'examiner2' => Lecturer::query()->where('nip', '198107212006042005')->firstOrFail(),
            'seminarExaminer1' => Lecturer::query()->where('nip', '198612182011011008')->firstOrFail(),
            'seminarExaminer2' => Lecturer::query()->where('nip', '198904272014042009')->firstOrFail(),
        ];

        foreach ($this->lecturers as $lecturer) {
            $this->usableAccount($lecturer->user);
        }

        [$documentTypes, $rooms] = $this->seedMasters();
        $periods = $this->seedPeriods($program, $documentTypes);

        $students = Student::query()
            ->where('study_program_id', $program->id)
            ->where('nim', '!=', '2021010001')
            ->whereNotNull('user_id')
            ->orderBy('nim')
            ->take(6)
            ->get();

        foreach ($students as $student) {
            $this->usableAccount($student->user);
        }

        [$pending, $supervised, $seminar, $defense, $revision, $graduate] = $students->all();

        $this->titlePending($pending);
        $this->supervisedWithDraft($supervised);
        $this->registeredForSeminar($seminar, $periods['proposal_seminar'], $documentTypes);
        $this->defenseInProgress($defense, $periods, $documentTypes, $rooms);
        $this->revisionInProgress($revision, $periods, $documentTypes, $rooms);
        $this->awaitingGraduation($graduate, $periods, $documentTypes, $rooms);
    }

    /**
     * @return array{0: array<string, DocumentType>, 1: list<Room>}
     */
    private function seedMasters(): array
    {
        $documentTypes = [];

        foreach ([
            'full_draft' => ['Naskah Lengkap', 'Naskah tugas akhir lengkap dalam PDF.'],
            'library' => ['Surat Bebas Pustaka', 'Dari perpustakaan kampus.'],
            'journal' => ['Artikel Jurnal', 'Artikel ilmiah dari tugas akhir beserta bukti submit atau terbit di jurnal (Pedoman Akademik Pasal 72).'],
        ] as $key => [$name, $description]) {
            $documentTypes[$key] = DocumentType::query()->firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $rooms = [
            Room::query()->firstOrCreate(['name' => 'Ruang Seminar 1'], ['location' => 'Gedung A lantai 2', 'capacity' => 30]),
            Room::query()->firstOrCreate(['name' => 'Ruang Seminar 2'], ['location' => 'Gedung A lantai 3', 'capacity' => 30]),
            Room::query()->firstOrCreate(['name' => 'Ruang Sidang'], ['location' => 'Gedung B lantai 1', 'capacity' => 15, 'meeting_url' => 'https://meet.example.test/ruang-sidang']),
        ];

        /* Placeholder rubrics: the campus has not decided the real components and weights. */
        foreach ([[ApprovalStage::ProposalSeminar, 65], [ApprovalStage::FinalDefense, 70]] as [$type, $passing]) {
            $rubric = RubricVersion::query()->firstOrCreate(
                ['type' => $type, 'study_program_id' => null, 'version' => 1],
                ['passing_score' => $passing, 'notes' => 'Rubrik contoh untuk demo; ganti sesuai ketentuan kampus.'],
            );

            if ($rubric->wasRecentlyCreated) {
                foreach ([['Penguasaan materi', 40], ['Metodologi', 30], ['Presentasi', 30]] as $index => [$name, $weight]) {
                    $rubric->components()->create(['name' => $name, 'weight' => $weight, 'sort_order' => $index + 1]);
                }
            }
        }

        $sequences = [
            (string) config('sintesa.graduation_sequence') => 'SK-YUD',
            (string) config('sintesa.supervisor_decree_sequence') => 'SK-PBB',
            (string) config('sintesa.examiner_decree_sequence') => 'SK-PGJ',
        ];

        foreach ($sequences as $module => $prefix) {
            NumberingSequence::query()->firstOrCreate(['module' => $module], [
                'prefix' => $prefix,
                'format' => '{prefix}/{year}/{roman_month}/{seq}',
                'next_number' => 1,
                'increment' => 1,
                'padding' => 3,
                'reset_type' => SequenceReset::Yearly,
            ]);
        }

        return [$documentTypes, $rooms];
    }

    /**
     * @param  array<string, DocumentType>  $documentTypes
     * @return array<string, ActivityPeriod>
     */
    private function seedPeriods(StudyProgram $program, array $documentTypes): array
    {
        $now = CarbonImmutable::now();
        $definitions = [
            'proposal_seminar' => [ApprovalStage::ProposalSeminar, 'Seminar Proposal Gelombang 1', []],
            'final_defense' => [ApprovalStage::FinalDefense, 'Sidang Akhir Gelombang 1', ['full_draft']],
            'yudisium' => [ApprovalStage::Yudisium, 'Yudisium Desember 2026', ['library', 'journal']],
        ];

        $periods = [];

        foreach ($definitions as $key => [$type, $name, $required]) {
            $period = ActivityPeriod::query()->firstOrCreate(
                ['study_program_id' => $program->id, 'type' => $type, 'name' => $name],
                ['opens_at' => $now->subWeek(), 'closes_at' => $now->addMonth(), 'created_by' => $this->sekprodi->id],
            );
            $period->documentTypes()->syncWithoutDetaching(array_map(fn (string $document): int => $documentTypes[$document]->id, $required));
            $periods[$key] = $period;
        }

        return $periods;
    }

    private function titlePending(Student $student): void
    {
        $thesis = $this->thesisFor($student);
        $this->submitTitles($thesis, TitleSubmissionStatus::Submitted);
    }

    private function supervisedWithDraft(Student $student): Thesis
    {
        $thesis = $this->approvedThesis($student, 'Pengaruh Literasi Keuangan terhadap Keputusan Investasi Mahasiswa');
        [$conversation1] = $this->conversationsOf($thesis);

        $this->conversations->post($conversation1, $student->user, ['type' => MessageType::Text, 'body' => 'Selamat pagi Pak, saya sudah menyusun Bab 1. Mohon arahannya.']);
        $this->conversations->post($conversation1, $this->lecturers['supervisor1']->user, ['type' => MessageType::Text, 'body' => 'Silakan unggah drafnya di sini, nanti saya periksa.']);
        $this->uploadDraft($thesis, $conversation1, $student->user, DocumentStage::Proposal, 'Bab 1 Pendahuluan', 1);

        return $thesis;
    }

    /**
     * @param  array<string, DocumentType>  $documentTypes
     */
    private function registeredForSeminar(Student $student, ActivityPeriod $period, array $documentTypes): void
    {
        $thesis = $this->approvedThesis($student, 'Analisis Kinerja Keuangan Bank Umum Syariah di Indonesia');
        $this->approvedDraft($thesis, DocumentStage::Proposal, ApprovalStage::ProposalSeminar, 'Proposal lengkap');

        $this->register($thesis, $period, $documentTypes, RegistrationStatus::Submitted);
    }

    /**
     * @param  array<string, ActivityPeriod>  $periods
     * @param  array<string, DocumentType>  $documentTypes
     * @param  list<Room>  $rooms
     */
    private function defenseInProgress(Student $student, array $periods, array $documentTypes, array $rooms): void
    {
        $thesis = $this->approvedThesis($student, 'Strategi Pemasaran Digital UMKM Batik di Kabupaten Bogor');
        $this->passedProposalSeminar($thesis, $periods['proposal_seminar'], $documentTypes, $rooms[0], CarbonImmutable::now()->subMonths(2));
        $this->approvedDraft($thesis, DocumentStage::Thesis, ApprovalStage::FinalDefense, 'Naskah lengkap');
        $registration = $this->register($thesis, $periods['final_defense'], $documentTypes, RegistrationStatus::Verified);
        $this->assignExaminers($thesis, ApprovalStage::FinalDefense);

        $schedule = $this->schedule($registration, $rooms[2], CarbonImmutable::now()->subHour());

        $this->assess($schedule, ['supervisor1' => [85, 80, 82], 'supervisor2' => [78, 80, 75]]);
    }

    /**
     * @param  array<string, ActivityPeriod>  $periods
     * @param  array<string, DocumentType>  $documentTypes
     * @param  list<Room>  $rooms
     */
    private function revisionInProgress(Student $student, array $periods, array $documentTypes, array $rooms): void
    {
        $thesis = $this->approvedThesis($student, 'Pengaruh Kepuasan Kerja terhadap Kinerja Karyawan Perbankan');
        $this->passedProposalSeminar($thesis, $periods['proposal_seminar'], $documentTypes, $rooms[1], CarbonImmutable::now()->subMonths(2));
        $this->finishedDefense($thesis, $periods['final_defense'], $documentTypes, $rooms[2], CarbonImmutable::now()->subWeeks(2), ExaminationOutcome::PassedWithRevision, 'Perbaiki pembahasan Bab 4 dan lengkapi daftar pustaka.');

        [$conversation1] = $this->conversationsOf($thesis);
        $version = $this->uploadDraft($thesis, $conversation1, $student->user, DocumentStage::Revision, 'Revisi Bab 4', 1);
        $this->approve($thesis, 1, ApprovalStage::Revision, $version);
    }

    /**
     * @param  array<string, ActivityPeriod>  $periods
     * @param  array<string, DocumentType>  $documentTypes
     * @param  list<Room>  $rooms
     */
    private function awaitingGraduation(Student $student, array $periods, array $documentTypes, array $rooms): void
    {
        $thesis = $this->approvedThesis($student, 'Analisis Faktor-Faktor yang Mempengaruhi Minat Menabung di Bank Syariah');
        $this->passedProposalSeminar($thesis, $periods['proposal_seminar'], $documentTypes, $rooms[0], CarbonImmutable::now()->subMonths(3));
        $this->finishedDefense($thesis, $periods['final_defense'], $documentTypes, $rooms[2], CarbonImmutable::now()->subWeeks(3), ExaminationOutcome::Passed, null);

        $registration = $this->register($thesis, $periods['yudisium'], $documentTypes, RegistrationStatus::Verified);

        if ($registration->graduation_decision_id === null) {
            $decision = GraduationDecision::query()->create([
                'activity_period_id' => $periods['yudisium']->id,
                'decree_number' => app(NumberGenerator::class)->next((string) config('sintesa.graduation_sequence')),
                'decided_on' => CarbonImmutable::now()->toDateString(),
                'notes' => 'SK contoh untuk demo, belum dipublikasikan.',
                'created_by' => $this->kaprodi->id,
            ]);
            $registration->includeInGraduationDecision($decision);
        }
    }

    /**
     * A proposal seminar that took place and was passed, the step every S1
     * thesis completes before its final defense.
     *
     * @param  array<string, DocumentType>  $documentTypes
     */
    private function passedProposalSeminar(Thesis $thesis, ActivityPeriod $period, array $documentTypes, Room $room, CarbonImmutable $startsAt): void
    {
        $this->approvedDraft($thesis, DocumentStage::Proposal, ApprovalStage::ProposalSeminar, 'Proposal lengkap');
        $registration = $this->register($thesis, $period, $documentTypes, RegistrationStatus::Verified);
        $this->assignExaminers($thesis, ApprovalStage::ProposalSeminar);

        $schedule = $this->schedule($registration, $room, $startsAt);
        $this->assess($schedule, [
            'supervisor1' => [80, 78, 82],
            'seminarExaminer1' => [76, 78, 80],
        ]);

        if ($schedule->result()->doesntExist()) {
            $schedule->result()->create([
                'rubric_version_id' => $schedule->rubric_version_id,
                'final_score' => round((float) $schedule->assessments()->avg('total_score'), 2),
                'outcome' => ExaminationOutcome::Passed,
                'notes' => null,
                'finalized_by' => $this->sekprodi->id,
                'finalized_at' => $startsAt->addHours(3),
            ]);
        }
    }

    /**
     * A defense that took place, was fully scored, and was finalized.
     *
     * @param  array<string, DocumentType>  $documentTypes
     */
    private function finishedDefense(Thesis $thesis, ActivityPeriod $period, array $documentTypes, Room $room, CarbonImmutable $startsAt, ExaminationOutcome $outcome, ?string $notes): void
    {
        $this->approvedDraft($thesis, DocumentStage::Thesis, ApprovalStage::FinalDefense, 'Naskah lengkap');
        $registration = $this->register($thesis, $period, $documentTypes, RegistrationStatus::Verified);
        $this->assignExaminers($thesis, ApprovalStage::FinalDefense);

        $schedule = $this->schedule($registration, $room, $startsAt);
        $this->assess($schedule, [
            'supervisor1' => [82, 80, 85],
            'supervisor2' => [80, 78, 80],
            'examiner1' => [75, 72, 78],
            'examiner2' => [78, 75, 80],
        ]);

        if ($schedule->result()->doesntExist()) {
            $schedule->result()->create([
                'rubric_version_id' => $schedule->rubric_version_id,
                'final_score' => round((float) $schedule->assessments()->avg('total_score'), 2),
                'outcome' => $outcome,
                'notes' => $notes,
                'finalized_by' => $this->sekprodi->id,
                'finalized_at' => $startsAt->addHours(3),
            ]);
        }
    }

    private function thesisFor(Student $student): Thesis
    {
        return $student->activeThesis ?? Thesis::query()->create([
            'student_id' => $student->id,
            'study_program_id' => $student->study_program_id,
            'active_student_id' => $student->id,
        ]);
    }

    private function submitTitles(Thesis $thesis, TitleSubmissionStatus $status): void
    {
        if ($thesis->titleSubmissions()->exists()) {
            return;
        }

        $submission = $thesis->titleSubmissions()->create([
            'status' => $status,
            'submitted_at' => CarbonImmutable::now()->subDays(2),
            'eligibility' => ['status' => 'eligible', 'reason' => null, 'items' => [], 'rule' => null, 'snapshot' => null],
        ]);

        foreach ([
            'Pengaruh Kualitas Layanan terhadap Loyalitas Nasabah Bank Daerah',
            'Analisis Rasio Keuangan untuk Memprediksi Kesulitan Keuangan Perusahaan Manufaktur',
            'Peran Media Sosial dalam Keputusan Pembelian Generasi Z',
        ] as $index => $title) {
            $submission->options()->create([
                'position' => $index + 1,
                'title' => $title,
                'summary' => 'Penelitian ini mengkaji topik tersebut dengan pendekatan kuantitatif pada objek penelitian di wilayah Jawa Barat.',
            ]);
        }
    }

    /**
     * A thesis whose title the Kaprodi approved, with both supervisors.
     */
    private function approvedThesis(Student $student, string $title): Thesis
    {
        $thesis = $this->thesisFor($student);

        if (! $thesis->hasApprovedTitle()) {
            $submission = $thesis->titleSubmissions()->create([
                'status' => TitleSubmissionStatus::Approved,
                'submitted_at' => CarbonImmutable::now()->subMonths(4),
                'eligibility' => ['status' => 'eligible', 'reason' => null, 'items' => [], 'rule' => null, 'snapshot' => null],
                'decided_by' => $this->kaprodi->id,
                'decided_at' => CarbonImmutable::now()->subMonths(4)->addDays(2),
            ]);
            $option = $submission->options()->create(['position' => 1, 'title' => $title, 'summary' => 'Ringkasan penelitian untuk data demo.']);
            $submission->update(['selected_option_id' => $option->id]);
            $thesis->update(['title' => $title, 'title_approved_at' => $submission->decided_at]);
        }

        if ($thesis->activeSupervisorAssignments()->doesntExist()) {
            $this->assignSupervisors->handle($thesis, $this->kaprodi, [
                1 => $this->lecturers['supervisor1']->id,
                2 => $this->lecturers['supervisor2']->id,
            ], null);
        }

        return $thesis->fresh() ?? $thesis;
    }

    /**
     * @return list<Conversation> conversation with supervisor 1, then 2
     */
    private function conversationsOf(Thesis $thesis): array
    {
        return array_values($thesis->conversations()->with('supervisorAssignment')->get()
            ->sortBy(fn (Conversation $conversation): int => $conversation->supervisorAssignment->position)
            ->all());
    }

    private function uploadDraft(Thesis $thesis, Conversation $conversation, User $student, DocumentStage $stage, string $topic, int $version): DocumentVersion
    {
        $document = $thesis->documents()->firstOrCreate(['stage' => $stage, 'topic' => $topic]);
        $existing = $document->versions()->where('version', $version)->first();

        if ($existing !== null) {
            return $existing;
        }

        $path = "drafts/{$thesis->id}/demo-{$stage->value}-v{$version}.pdf";
        Storage::disk('local')->put($path, "%PDF-1.4\n% SINTASI demo draft\n");

        $documentVersion = $document->versions()->create([
            'version' => $version,
            'file_path' => $path,
            'original_name' => str($topic)->slug().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => (int) Storage::disk('local')->size($path),
            'uploaded_by' => $student->id,
        ]);

        $this->conversations->post($conversation, $student, [
            'type' => MessageType::Draft,
            'document_version_id' => $documentVersion->id,
        ]);

        return $documentVersion;
    }

    /**
     * A draft approved by both supervisors for the stage.
     */
    private function approvedDraft(Thesis $thesis, DocumentStage $documentStage, ApprovalStage $stage, string $topic): DocumentVersion
    {
        [$conversation1] = $this->conversationsOf($thesis);
        $version = $this->uploadDraft($thesis, $conversation1, $thesis->student->user, $documentStage, $topic, 1);

        foreach ([1, 2] as $position) {
            $this->approve($thesis, $position, $stage, $version);
        }

        return $version;
    }

    private function approve(Thesis $thesis, int $position, ApprovalStage $stage, DocumentVersion $version): void
    {
        $assignment = $thesis->activeSupervisorAssignments()->where('position', $position)->firstOrFail();

        DraftReview::query()->firstOrCreate(
            ['document_version_id' => $version->id, 'supervisor_assignment_id' => $assignment->id],
            ['status' => DraftReviewStatus::Approved, 'reviewed_at' => CarbonImmutable::now()->subDays(10)],
        );

        StageApproval::query()->firstOrCreate(
            ['thesis_id' => $thesis->id, 'supervisor_assignment_id' => $assignment->id, 'stage' => $stage, 'revoked_at' => null],
            ['document_version_id' => $version->id, 'approved_at' => CarbonImmutable::now()->subDays(10)],
        );
    }

    /**
     * @param  array<string, DocumentType>  $documentTypes
     */
    private function register(Thesis $thesis, ActivityPeriod $period, array $documentTypes, RegistrationStatus $status): Registration
    {
        $registration = Registration::query()->firstOrCreate(
            ['activity_period_id' => $period->id, 'thesis_id' => $thesis->id],
            [
                'status' => $status,
                'submitted_at' => CarbonImmutable::now()->subDays(5),
                'verified_by' => $status === RegistrationStatus::Verified ? $this->sekprodi->id : null,
                'verified_at' => $status === RegistrationStatus::Verified ? CarbonImmutable::now()->subDays(4) : null,
            ],
        );

        if ($registration->wasRecentlyCreated) {
            foreach ($period->documentTypes as $documentType) {
                $path = "registrations/{$registration->id}/demo-{$documentType->id}.pdf";
                Storage::disk('local')->put($path, "%PDF-1.4\n% SINTASI demo document\n");

                $registration->documents()->create([
                    'document_type_id' => $documentType->id,
                    'file_path' => $path,
                    'original_name' => str($documentType->name)->slug().'.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => (int) Storage::disk('local')->size($path),
                ]);
            }
        }

        return $registration;
    }

    /**
     * Seminar and defense examiners are different lecturers, to show that
     * the Kaprodi appoints each activity's examiners separately.
     */
    private function assignExaminers(Thesis $thesis, ApprovalStage $stage): void
    {
        $prefix = $stage === ApprovalStage::ProposalSeminar ? 'seminarExaminer' : 'examiner';

        if ($thesis->activeExaminersFor($stage)->doesntExist()) {
            $this->assignExaminers->handle($thesis, $stage, $this->kaprodi, array_intersect_key([
                1 => $this->lecturers["{$prefix}1"]->id,
                2 => $this->lecturers["{$prefix}2"]->id,
            ], array_flip($stage->examinerPositions())), null);
        }
    }

    private function schedule(Registration $registration, Room $room, CarbonImmutable $startsAt): Schedule
    {
        return Schedule::query()->firstOrCreate(['registration_id' => $registration->id], [
            'room_id' => $room->id,
            'rubric_version_id' => RubricVersion::current($registration->activityPeriod->type, $registration->activityPeriod->study_program_id)?->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHours(2),
            'meeting_url' => $room->meeting_url,
            'published_at' => $startsAt->subDays(3),
            'created_by' => $this->sekprodi->id,
        ]);
    }

    /**
     * @param  array<string, list<int>>  $scoresByAssessor  key of $this->lecturers => score per rubric component
     */
    private function assess(Schedule $schedule, array $scoresByAssessor): void
    {
        $rubric = $schedule->rubricVersion()->with('components')->firstOrFail();

        foreach ($scoresByAssessor as $key => $scores) {
            $lecturer = $this->lecturers[$key];
            $isExaminer = str_contains(strtolower($key), 'examiner');

            if ($schedule->assessments()->where('lecturer_id', $lecturer->id)->exists()) {
                continue;
            }

            $total = 0.0;

            foreach ($rubric->components as $index => $component) {
                $total += ($scores[$index] ?? 0) * (float) $component->weight / 100;
            }

            $assessment = $schedule->assessments()->create([
                'lecturer_id' => $lecturer->id,
                'role' => $isExaminer ? 'examiner' : 'supervisor',
                'position' => (int) substr($key, -1),
                'rubric_version_id' => $rubric->id,
                'total_score' => round($total, 2),
                'submitted_at' => $schedule->starts_at->addHours(2),
            ]);

            foreach ($rubric->components as $index => $component) {
                $assessment->items()->create(['rubric_component_id' => $component->id, 'score' => $scores[$index] ?? 0]);
            }
        }
    }

    /**
     * Demo accounts sign in with "password" and skip the forced change.
     */
    private function usableAccount(?User $user): void
    {
        $user?->forceFill(['password' => Hash::make('password'), 'must_change_password' => false])->save();
    }
}
