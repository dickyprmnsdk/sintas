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
use App\Enums\TitleSubmissionStatus;
use App\Models\ActivityPeriod;
use App\Models\Conversation;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use App\Models\GraduationDecision;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\Room;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\StageApproval;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use App\Services\Numbering\NumberGenerator;
use App\Services\Supervision\ConversationManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * One S1 Manajemen student, Taufik Pratama (NIM 2021010012), who has
 * finished every stage: title, supervision chats with Agus Setiawan and
 * Fajar Nugroho, proposal seminar, final defense, revision, and a published
 * graduation decree. Every student page has content, for report screenshots.
 *
 * Runs after DemoScenarioSeeder, whose periods, rooms, rubrics, and
 * document types it reuses. Skipped when the student already has a thesis.
 */
class ShowcaseJourneySeeder extends Seeder
{
    public const NIM = '2021010012';

    /**
     * Stages the story can stop at: the student is ready to register for the
     * proposal seminar or the final defense, has passed the defense with
     * revision still to do, is ready to register for yudisium, or has graduated.
     */
    public const STAGES = ['sempro', 'sidang', 'revisi', 'yudisium', 'lulus'];

    /** Where the story stops; see STAGES. */
    public string $until = 'lulus';

    private Student $student;

    private User $studentUser;

    private User $kaprodi;

    private User $sekprodi;

    /** @var array{agus: Lecturer, fajar: Lecturer, hendra: Lecturer, lina: Lecturer, rizky: Lecturer} */
    private array $lecturers;

    private Thesis $thesis;

    private Conversation $chatAgus;

    private Conversation $chatFajar;

    public function __construct(
        private readonly AssignSupervisors $assignSupervisors,
        private readonly AssignExaminers $assignExaminers,
        private readonly ConversationManager $conversations,
        private readonly NumberGenerator $numbers,
    ) {}

    public function run(): void
    {
        $student = Student::query()->where('nim', self::NIM)->whereNotNull('user_id')->first();

        if ($student === null || Thesis::query()->where('student_id', $student->id)->exists()) {
            return;
        }

        $this->student = $student;
        $this->studentUser = $student->user;
        $this->kaprodi = User::query()->where('email', 'kaprodi@sintesa.test')->firstOrFail();
        $this->sekprodi = User::query()->where('email', 'sekprodi@sintesa.test')->firstOrFail();
        $this->lecturers = [
            'agus' => Lecturer::query()->where('nidn', '0418128601')->firstOrFail(),
            'fajar' => Lecturer::query()->where('nidn', '0411059101')->firstOrFail(),
            'hendra' => Lecturer::query()->where('nidn', '0414047801')->firstOrFail(),
            'lina' => Lecturer::query()->where('nidn', '0430107901')->firstOrFail(),
            'rizky' => Lecturer::query()->where('nidn', '0405098301')->firstOrFail(),
        ];

        /* A graduate has completed every credit; the sync data predates that. */
        $student->latestAcademicSnapshot?->update(['credits_earned' => 144, 'd_grades_count' => 0, 'e_grades_count' => 0]);

        $start = CarbonImmutable::now()->subMonths(8)->setTime(9, 0);

        try {
            $this->titleAndSupervisors($start);
            $this->proposalSupervision($start->addWeeks(2));

            if ($this->reaches('sidang')) {
                $this->proposalSeminar($start->addMonths(3));
                $this->thesisSupervision($start->addMonths(4));
            }

            if ($this->reaches('revisi')) {
                $this->finalDefense($start->addMonths(6)->addWeeks(2));
            }

            if ($this->reaches('yudisium')) {
                $this->revision($start->addMonths(7));
            }

            if ($this->reaches('lulus')) {
                $this->yudisium($start->addMonths(7)->addWeeks(2));
            }
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    private function reaches(string $stage): bool
    {
        return array_search($this->until, self::STAGES, true) >= array_search($stage, self::STAGES, true);
    }

    private function titleAndSupervisors(CarbonImmutable $at): void
    {
        $this->travel($at);

        $this->thesis = Thesis::query()->create([
            'student_id' => $this->student->id,
            'study_program_id' => $this->student->study_program_id,
            'active_student_id' => $this->student->id,
        ]);

        $submission = $this->thesis->titleSubmissions()->create([
            'status' => TitleSubmissionStatus::Approved,
            'submitted_at' => $at,
            'eligibility' => ['status' => 'eligible', 'reason' => null, 'items' => [], 'rule' => null, 'snapshot' => null],
            'decided_by' => $this->kaprodi->id,
            'decided_at' => $at->addDays(3),
            'decision_notes' => 'Judul kedua paling relevan dan datanya tersedia. Silakan lanjutkan dengan pembimbing yang ditetapkan.',
        ]);

        $options = [];

        foreach ([
            ['Pengaruh Kualitas Pelayanan Digital terhadap Kepuasan Nasabah Bank Syariah', 'Mengukur pengaruh kemudahan, keandalan, dan keamanan layanan mobile banking terhadap kepuasan nasabah bank syariah di Kabupaten Sukabumi.'],
            ['Pengaruh Literasi Keuangan dan Gaya Hidup terhadap Perilaku Menabung Mahasiswa', 'Penelitian kuantitatif dengan kuesioner kepada mahasiswa STIE Latifah Mubarokiyah untuk melihat pengaruh literasi keuangan dan gaya hidup terhadap kebiasaan menabung.'],
            ['Analisis Strategi Pemasaran UMKM Kuliner melalui Media Sosial', 'Studi kasus pada UMKM kuliner di sekitar kampus tentang pemanfaatan Instagram dan TikTok untuk meningkatkan penjualan.'],
        ] as $index => [$title, $summary]) {
            $options[] = $submission->options()->create(['position' => $index + 1, 'title' => $title, 'summary' => $summary]);
        }

        $submission->update(['selected_option_id' => $options[1]->id]);
        $this->thesis->update(['title' => $options[1]->title, 'title_approved_at' => $at->addDays(3)]);

        $this->travel($at->addDays(4));
        $this->assignSupervisors->handle($this->thesis, $this->kaprodi, [
            1 => $this->lecturers['agus']->id,
            2 => $this->lecturers['fajar']->id,
        ], null);

        $this->thesis->refresh();
        [$this->chatAgus, $this->chatFajar] = array_values($this->thesis->conversations()->with('supervisorAssignment')->get()
            ->sortBy(fn (Conversation $conversation): int => $conversation->supervisorAssignment->position)
            ->all());
    }

    private function proposalSupervision(CarbonImmutable $at): void
    {
        $agus = $this->lecturers['agus']->user;
        $fajar = $this->lecturers['fajar']->user;

        $this->say($this->chatAgus, $this->studentUser, $at, 'Assalamualaikum Pak Agus, saya Taufik. Judul saya sudah disetujui Kaprodi. Kapan saya bisa mulai bimbingan Bab 1?');
        $this->say($this->chatAgus, $agus, $at->addHours(2), 'Waalaikumsalam Taufik. Silakan langsung kirim draf Bab 1 lewat tombol **Kirim draft**, nanti saya review di sini.');
        $bab1 = $this->draft($this->chatAgus, DocumentStage::Proposal, 'Bab 1 Pendahuluan', $at->addDays(3));
        $this->review($this->chatAgus, $bab1, DraftReviewStatus::RevisionRequested, 'Latar belakang masih terlalu umum. Tambahkan data survei OJK tentang indeks literasi keuangan dan perjelas rumusan masalahnya.', $at->addDays(5));
        $this->say($this->chatAgus, $this->studentUser, $at->addDays(5)->addHours(3), 'Baik Pak, terima kasih. Saya perbaiki dan kirim ulang minggu ini.');
        $bab1Revised = $this->draft($this->chatAgus, DocumentStage::Proposal, 'Bab 1 Pendahuluan', $at->addDays(9));
        $this->review($this->chatAgus, $bab1Revised, DraftReviewStatus::Approved, 'Sudah jauh lebih baik. Lanjutkan ke Bab 2 dan Bab 3.', $at->addDays(10));

        $this->say($this->chatFajar, $this->studentUser, $at->addDays(12), 'Selamat siang Pak Fajar, saya ingin konsultasi metode penelitian. Apakah kuesioner cukup memakai skala Likert 5 poin?');
        $this->say($this->chatFajar, $fajar, $at->addDays(12)->addHours(4), 'Boleh, skala Likert 5 poin sudah umum. Pastikan nanti diuji validitas dan reliabilitasnya. Kirim rancangan kuesionernya ya.');
        $this->attachment($this->chatFajar, $this->studentUser, $at->addDays(13), 'rancangan-kuesioner.pdf');
        $this->say($this->chatFajar, $fajar, $at->addDays(14), 'Sudah saya lihat. Indikator gaya hidup sudah sesuai teori, tinggal sampelnya dihitung dengan rumus Slovin.');

        $proposal = $this->draft($this->chatAgus, DocumentStage::Proposal, 'Proposal lengkap', $at->addMonths(2), withPresentation: true);
        $this->say($this->chatAgus, $this->studentUser, $at->addMonths(2)->addMinutes(5), 'Pak, ini proposal lengkap Bab 1 sampai Bab 3 beserta slide presentasinya. Mohon ACC untuk seminar proposal.');

        foreach ([[$this->chatAgus, 'Proposal sudah layak diseminarkan.'], [$this->chatFajar, 'Metodologi sudah tepat. Silakan daftar seminar proposal.']] as $index => [$conversation, $notes]) {
            $this->review($conversation, $proposal, DraftReviewStatus::Approved, $notes, $at->addMonths(2)->addDays(2 + $index));
            $this->approve($conversation, ApprovalStage::ProposalSeminar, $proposal, $at->addMonths(2)->addDays(2 + $index)->addMinutes(10));
        }
    }

    private function proposalSeminar(CarbonImmutable $at): void
    {
        $registration = $this->register($this->period(ApprovalStage::ProposalSeminar), $at);

        $this->travel($at->addDays(2));
        $this->assignExaminers->handle($this->thesis, ApprovalStage::ProposalSeminar, $this->kaprodi, [1 => $this->lecturers['hendra']->id], null);

        $startsAt = $at->addWeeks(2)->setTime(9, 0);
        $schedule = $this->schedule($registration, 'Ruang Seminar 1', $startsAt, $at->addDays(4));
        $this->presentation($registration, $startsAt->subDay(), 'slide-seminar-proposal.pptx');

        $this->assess($schedule, ApprovalStage::ProposalSeminar, [
            ['agus', 'supervisor', 1, [85, 80, 84], 'Penguasaan materi baik.'],
            ['hendra', 'examiner', 1, [80, 78, 82], 'Perjelas definisi operasional variabel.'],
        ]);
        $this->finalize($schedule, ExaminationOutcome::Passed, null);
    }

    private function thesisSupervision(CarbonImmutable $at): void
    {
        $fajar = $this->lecturers['fajar']->user;

        $this->say($this->chatFajar, $this->studentUser, $at, 'Pak Fajar, data kuesioner sudah terkumpul dari 120 responden. Saya kirim Bab 4 hasil olah datanya.');
        $bab4 = $this->draft($this->chatFajar, DocumentStage::Thesis, 'Bab 4 Hasil dan Pembahasan', $at->addHours(1));
        $this->review($this->chatFajar, $bab4, DraftReviewStatus::RevisionRequested, 'Tabel uji asumsi klasik belum lengkap, tambahkan uji heteroskedastisitas. Pembahasan juga perlu dikaitkan dengan penelitian terdahulu.', $at->addDays(3));
        $bab4Revised = $this->draft($this->chatFajar, DocumentStage::Thesis, 'Bab 4 Hasil dan Pembahasan', $at->addDays(10));
        $this->review($this->chatFajar, $bab4Revised, DraftReviewStatus::Approved, 'Bab 4 sudah baik. Lanjutkan Bab 5 lalu kirim naskah lengkap.', $at->addDays(12));
        $this->say($this->chatFajar, $fajar, $at->addDays(12)->addMinutes(2), 'Jangan lupa siapkan juga artikel jurnalnya untuk syarat yudisium.');

        $fullDraft = $this->draft($this->chatAgus, DocumentStage::Thesis, 'Naskah lengkap', $at->addMonths(2), withPresentation: true);
        $this->say($this->chatAgus, $this->studentUser, $at->addMonths(2)->addMinutes(5), 'Pak Agus, naskah lengkap Bab 1 sampai Bab 5 sudah saya kirim. Mohon ACC sidang akhir.');

        foreach ([[$this->chatAgus, 'Naskah siap disidangkan.'], [$this->chatFajar, 'Disetujui untuk sidang akhir.']] as $index => [$conversation, $notes]) {
            $this->review($conversation, $fullDraft, DraftReviewStatus::Approved, $notes, $at->addMonths(2)->addDays(2 + $index));
            $this->approve($conversation, ApprovalStage::FinalDefense, $fullDraft, $at->addMonths(2)->addDays(2 + $index)->addMinutes(10));
        }
    }

    private function finalDefense(CarbonImmutable $at): void
    {
        $registration = $this->register($this->period(ApprovalStage::FinalDefense), $at);

        $this->travel($at->addDays(2));
        $this->assignExaminers->handle($this->thesis, ApprovalStage::FinalDefense, $this->kaprodi, [
            1 => $this->lecturers['lina']->id,
            2 => $this->lecturers['rizky']->id,
        ], null);

        $startsAt = $at->addWeeks(2)->setTime(13, 0);
        $schedule = $this->schedule($registration, 'Ruang Sidang', $startsAt, $at->addDays(4));
        $this->presentation($registration, $startsAt->subDay(), 'slide-sidang-akhir.pptx');

        $this->assess($schedule, ApprovalStage::FinalDefense, [
            ['agus', 'supervisor', 1, [86, 82, 85], 'Jawaban atas pertanyaan penguji runtut.'],
            ['fajar', 'supervisor', 2, [84, 80, 82], null],
            ['lina', 'examiner', 1, [78, 76, 80], 'Implikasi manajerial perlu dipertajam.'],
            ['rizky', 'examiner', 2, [80, 78, 81], 'Rapikan format daftar pustaka.'],
        ]);
        $this->finalize($schedule, ExaminationOutcome::PassedWithRevision, 'Pertajam implikasi manajerial di Bab 5 dan rapikan daftar pustaka sesuai pedoman penulisan.');
    }

    private function revision(CarbonImmutable $at): void
    {
        $this->say($this->chatAgus, $this->studentUser, $at, 'Pak, revisi pascasidang sudah saya kerjakan: implikasi manajerial di Bab 5 dan daftar pustaka. Mohon diperiksa.');
        $revision = $this->draft($this->chatAgus, DocumentStage::Revision, 'Revisi pascasidang', $at->addMinutes(3));

        foreach ([[$this->chatAgus, 'Revisi sudah sesuai catatan penguji.'], [$this->chatFajar, 'Revisi disetujui.']] as $index => [$conversation, $notes]) {
            $this->review($conversation, $revision, DraftReviewStatus::Approved, $notes, $at->addDays(2 + $index));
            $this->approve($conversation, ApprovalStage::Revision, $revision, $at->addDays(2 + $index)->addMinutes(10));
        }

        $this->say($this->chatAgus, $this->lecturers['agus']->user, $at->addDays(3)->addHours(1), 'Selamat Taufik, silakan lanjut daftar yudisium.');
    }

    private function yudisium(CarbonImmutable $at): void
    {
        $period = $this->period(ApprovalStage::Yudisium);
        $registration = $this->register($period, $at);

        $this->travel($at->addWeek());
        $decision = GraduationDecision::query()->create([
            'activity_period_id' => $period->id,
            'decree_number' => $this->numbers->next((string) config('sintesa.graduation_sequence')),
            'decided_on' => $at->addWeek()->toDateString(),
            'notes' => 'SK kelulusan yudisium periode Desember 2026.',
            'published_at' => $at->addWeek()->addHours(2),
            'created_by' => $this->kaprodi->id,
        ]);
        $registration->includeInGraduationDecision($decision);
    }

    private function period(ApprovalStage $type): ActivityPeriod
    {
        return ActivityPeriod::query()
            ->where('study_program_id', $this->student->study_program_id)
            ->where('type', $type)
            ->oldest('id')
            ->firstOrFail();
    }

    /**
     * A registration verified by the Sekprodi, with the period's required documents.
     */
    private function register(ActivityPeriod $period, CarbonImmutable $at): Registration
    {
        $this->travel($at);

        $registration = Registration::query()->create([
            'activity_period_id' => $period->id,
            'thesis_id' => $this->thesis->id,
            'status' => RegistrationStatus::Verified,
            'submitted_at' => $at,
            'verified_by' => $this->sekprodi->id,
            'verified_at' => $at->addDay(),
            'verification_notes' => 'Berkas lengkap.',
        ]);

        foreach ($period->documentTypes as $documentType) {
            $registration->documents()->create([
                'document_type_id' => $documentType->id,
                ...$this->storeFile("registrations/{$registration->id}/showcase-{$documentType->id}.pdf", $this->documentName($documentType)),
            ]);
        }

        return $registration;
    }

    private function documentName(DocumentType $documentType): string
    {
        return str($documentType->name)->slug().'-taufik-pratama.pdf';
    }

    private function presentation(Registration $registration, CarbonImmutable $at, string $name): void
    {
        $path = "registrations/{$registration->id}/presentation-showcase.pptx";
        Storage::disk('local')->put($path, 'SINTASI demo presentation');

        $registration->update([
            'presentation_path' => $path,
            'presentation_name' => $name,
            'presentation_size' => (int) Storage::disk('local')->size($path),
            'presentation_uploaded_at' => $at,
        ]);
    }

    private function schedule(Registration $registration, string $roomName, CarbonImmutable $startsAt, CarbonImmutable $publishedAt): Schedule
    {
        $this->travel($publishedAt);
        $room = Room::query()->where('name', $roomName)->firstOrFail();

        return Schedule::query()->create([
            'registration_id' => $registration->id,
            'room_id' => $room->id,
            'rubric_version_id' => RubricVersion::current($registration->activityPeriod->type, $this->student->study_program_id)?->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHours(2),
            'meeting_url' => $room->meeting_url,
            'published_at' => $publishedAt,
            'created_by' => $this->sekprodi->id,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: list<int>, 4: string|null}>  $scores  lecturer key, role, position, score per rubric component, notes
     */
    private function assess(Schedule $schedule, ApprovalStage $stage, array $scores): void
    {
        $rubric = $schedule->rubricVersion()->with('components')->firstOrFail();
        $submittedAt = $schedule->starts_at->toImmutable()->addHours(2);
        $this->travel($submittedAt);

        foreach ($scores as [$key, $role, $position, $componentScores, $notes]) {
            $total = 0.0;

            foreach ($rubric->components as $index => $component) {
                $total += ($componentScores[$index] ?? 0) * (float) $component->weight / 100;
            }

            $assessment = $schedule->assessments()->create([
                'lecturer_id' => $this->lecturers[$key]->id,
                'role' => $role,
                'position' => $position,
                'rubric_version_id' => $rubric->id,
                'total_score' => round($total, 2),
                'notes' => $notes,
                'submitted_at' => $submittedAt,
            ]);

            foreach ($rubric->components as $index => $component) {
                $assessment->items()->create(['rubric_component_id' => $component->id, 'score' => $componentScores[$index] ?? 0]);
            }
        }
    }

    private function finalize(Schedule $schedule, ExaminationOutcome $outcome, ?string $notes): void
    {
        $finalizedAt = $schedule->starts_at->toImmutable()->addHours(3);
        $this->travel($finalizedAt);

        $schedule->result()->create([
            'rubric_version_id' => $schedule->rubric_version_id,
            'final_score' => round((float) $schedule->assessments()->avg('total_score'), 2),
            'outcome' => $outcome,
            'notes' => $notes,
            'finalized_by' => $this->sekprodi->id,
            'finalized_at' => $finalizedAt,
        ]);
    }

    private function say(Conversation $conversation, User $sender, CarbonImmutable $at, string $body): void
    {
        $this->travel($at);
        $this->conversations->post($conversation, $sender, ['type' => MessageType::Text, 'body' => $body]);
    }

    private function attachment(Conversation $conversation, User $sender, CarbonImmutable $at, string $name): void
    {
        $this->travel($at);
        $file = $this->storeFile("attachments/{$conversation->id}/showcase-".str($name)->slug().'.pdf', $name);

        $this->conversations->post($conversation, $sender, [
            'type' => MessageType::File,
            'attachment_path' => $file['file_path'],
            'attachment_name' => $file['original_name'],
            'attachment_mime' => $file['mime_type'],
            'attachment_size' => $file['size'],
        ]);
    }

    /**
     * The next version of a draft topic, sent by the student into the chat.
     */
    private function draft(Conversation $conversation, DocumentStage $stage, string $topic, CarbonImmutable $at, bool $withPresentation = false): DocumentVersion
    {
        $this->travel($at);

        $document = $this->thesis->documents()->firstOrCreate(['stage' => $stage, 'topic' => $topic]);
        $version = (int) $document->versions()->max('version') + 1;
        $file = $this->storeFile("drafts/{$this->thesis->id}/showcase-".str($topic)->slug()."-v{$version}.pdf", str($topic)->slug()."-v{$version}.pdf");

        $presentation = [];

        if ($withPresentation) {
            $presentationPath = "drafts/{$this->thesis->id}/showcase-".str($topic)->slug()."-v{$version}.pptx";
            Storage::disk('local')->put($presentationPath, 'SINTASI demo presentation');
            $presentation = [
                'presentation_path' => $presentationPath,
                'presentation_name' => 'slide-'.str($topic)->slug().'.pptx',
                'presentation_size' => (int) Storage::disk('local')->size($presentationPath),
            ];
        }

        $documentVersion = $document->versions()->create([
            'version' => $version,
            ...$file,
            ...$presentation,
            'uploaded_by' => $this->studentUser->id,
        ]);

        $this->conversations->post($conversation, $this->studentUser, [
            'type' => MessageType::Draft,
            'document_version_id' => $documentVersion->id,
        ]);

        return $documentVersion;
    }

    private function review(Conversation $conversation, DocumentVersion $version, DraftReviewStatus $status, string $notes, CarbonImmutable $at): void
    {
        $this->travel($at);

        $review = DraftReview::query()->create([
            'document_version_id' => $version->id,
            'supervisor_assignment_id' => $conversation->supervisor_assignment_id,
            'status' => $status,
            'notes' => $notes,
            'reviewed_at' => $at,
        ]);

        $this->conversations->post($conversation, $conversation->supervisorAssignment->lecturer->user, [
            'type' => MessageType::DraftReview,
            'body' => $notes,
            'document_version_id' => $version->id,
            'draft_review_id' => $review->id,
        ]);
    }

    private function approve(Conversation $conversation, ApprovalStage $stage, DocumentVersion $version, CarbonImmutable $at): void
    {
        $this->travel($at);

        $approval = StageApproval::query()->create([
            'thesis_id' => $this->thesis->id,
            'supervisor_assignment_id' => $conversation->supervisor_assignment_id,
            'stage' => $stage,
            'document_version_id' => $version->id,
            'notes' => null,
            'approved_at' => $at,
        ]);

        $this->conversations->post($conversation, $conversation->supervisorAssignment->lecturer->user, [
            'type' => MessageType::Approval,
            'document_version_id' => $version->id,
            'stage_approval_id' => $approval->id,
        ]);
    }

    /**
     * @return array{file_path: string, original_name: string, mime_type: string, size: int}
     */
    private function storeFile(string $path, string $name): array
    {
        Storage::disk('local')->put($path, "%PDF-1.4\n% SINTASI demo file\n");

        return [
            'file_path' => $path,
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size' => (int) Storage::disk('local')->size($path),
        ];
    }

    /**
     * Timestamps (created_at, assigned_at, ...) follow the story's timeline.
     */
    private function travel(CarbonImmutable $at): void
    {
        Carbon::setTestNow($at);
        CarbonImmutable::setTestNow($at);
    }
}
