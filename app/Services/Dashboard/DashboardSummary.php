<?php

namespace App\Services\Dashboard;

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\Feature;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\SupervisionPeriodStatus;
use App\Enums\TitleSubmissionStatus;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\GraduationDecision;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\User;
use App\Services\Supervision\ConversationManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The quick-information cards of the dashboard: for each role of the user,
 * the counts that need attention, each linking to the page that handles it.
 * A card is left out when the user may not open its page.
 *
 * @phpstan-type Card array{key: string, value: int|string|null, href: string, tone: 'default'|'attention'|'success'}
 */
class DashboardSummary
{
    public function __construct(private readonly ConversationManager $conversations) {}

    /**
     * @return list<array{role: string, cards: list<Card>}>
     */
    public function sectionsFor(User $user): array
    {
        $sections = [
            'kaprodi' => $this->kaprodi($user),
            'sekprodi' => $this->sekprodi($user),
            'dosen' => $user->lecturer === null ? [] : $this->lecturer($user, $user->lecturer),
            'mahasiswa' => $user->student === null ? [] : $this->student($user, $user->student),
        ];

        $result = [];

        foreach ($sections as $role => $cards) {
            if ($cards !== []) {
                $result[] = ['role' => $role, 'cards' => $cards];
            }
        }

        return $result;
    }

    /**
     * @return list<Card>
     */
    private function kaprodi(User $user): array
    {
        $programIds = $user->hasRole(Role::Admin->value) ? [] : ($user->managedProgramIds(Role::Kaprodi) ?? []);

        if ($programIds === []) {
            return [];
        }

        $overdue = Thesis::query()
            ->active()
            ->whereIn('study_program_id', $programIds)
            ->where('title_approved_at', '<=', CarbonImmutable::now()->subMonths((int) config('sintesa.supervision_period.months') + (int) config('sintesa.supervision_period.extension_months')))
            ->get()
            ->filter(fn (Thesis $thesis): bool => $thesis->supervisionPeriodStatus(CarbonImmutable::now()) === SupervisionPeriodStatus::Overdue)
            ->count();

        return $this->allowed($user, [
            [Feature::TitleApprovals, $this->count('titlesPending', TitleSubmission::query()
                ->where('status', TitleSubmissionStatus::Submitted)
                ->whereHas('thesis', fn ($query) => $query->whereIn('study_program_id', $programIds)), 'prodi.title-submissions.index')],
            [Feature::SupervisorAssignments, $this->count('withoutSupervisors', Thesis::query()
                ->active()
                ->whereNotNull('title_approved_at')
                ->whereIn('study_program_id', $programIds)
                ->doesntHave('activeSupervisorAssignments'), 'prodi.supervisor-assignments.index')],
            [Feature::ExaminerAssignments, $this->count('withoutExaminers', $this->registrations($programIds, ...ApprovalStage::activities())
                ->where('status', RegistrationStatus::Verified)
                ->whereDoesntHave('schedule.result')
                ->where(function (Builder $query): void {
                    foreach (ApprovalStage::activities() as $stage) {
                        $query->orWhere(fn (Builder $query) => $query
                            ->whereHas('activityPeriod', fn (Builder $period) => $period->where('type', $stage))
                            ->whereHas('thesis', fn (Builder $thesis) => $thesis->whereHas(
                                'activeExaminerAssignments',
                                fn (Builder $assignment) => $assignment->where('stage', $stage)->whereIn('position', $stage->examinerPositions()),
                                '<',
                                count($stage->examinerPositions()),
                            )));
                    }
                }), 'prodi.examiner-assignments.index')],
            [Feature::Monitorings, $this->card('overdueSupervision', $overdue, route('prodi.monitoring.index', absolute: false), $overdue > 0 ? 'attention' : 'success')],
            [Feature::GraduationDecisions, $this->count('decreesUnpublished', GraduationDecision::query()
                ->whereNull('published_at')
                ->whereHas('activityPeriod', fn ($query) => $query->whereIn('study_program_id', $programIds)), 'prodi.graduation-decisions.index')],
        ]);
    }

    /**
     * @return list<Card>
     */
    private function sekprodi(User $user): array
    {
        $programIds = $user->hasRole(Role::Admin->value) ? [] : ($user->managedProgramIds(Role::Sekprodi) ?? []);

        if ($programIds === []) {
            return [];
        }

        $schedules = fn (): Builder => Schedule::query()
            ->whereHas('registration.activityPeriod', fn ($query) => $query->whereIn('study_program_id', $programIds));

        return $this->allowed($user, [
            [Feature::Registrations, $this->count('registrationsPending', $this->registrations($programIds)
                ->where('status', RegistrationStatus::Submitted), 'prodi.registrations.index')],
            [Feature::Schedules, $this->count('unscheduled', $this->registrations($programIds, ...ApprovalStage::activities())
                ->where('status', RegistrationStatus::Verified)
                ->doesntHave('schedule'), 'prodi.schedules.index', ['state' => 'unscheduled'])],
            [Feature::Schedules, $this->count('schedulesUnpublished', $schedules()->whereNull('published_at'), 'prodi.schedules.index', ['state' => 'draft'])],
            [Feature::ExaminationResults, $this->count('resultsPending', $schedules()
                ->whereNotNull('published_at')
                ->where('starts_at', '<=', CarbonImmutable::now())
                ->doesntHave('result'), 'prodi.examination-results.index')],
            [Feature::Yudisiums, $this->count('awaitingDecree', $this->registrations($programIds, ApprovalStage::Yudisium)
                ->where('status', RegistrationStatus::Verified)
                ->whereNull('graduation_decision_id'), 'prodi.yudisium.index')],
        ]);
    }

    /**
     * @return list<Card>
     */
    private function lecturer(User $user, Lecturer $lecturer): array
    {
        $assignments = SupervisorAssignment::query()
            ->active()
            ->where('lecturer_id', $lecturer->id)
            ->whereHas('thesis', fn ($query) => $query->active())
            ->get();

        $drafts = $assignments->isEmpty() ? 0 : DocumentVersion::query()
            ->whereHas('document', fn ($query) => $query->whereIn('thesis_id', $assignments->pluck('thesis_id')))
            ->latestOfItsDocument()
            ->unreviewedBy(array_values($assignments->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()))
            ->count();

        $upcoming = Schedule::query()
            ->whereNotNull('published_at')
            ->whereBetween('starts_at', [CarbonImmutable::now(), CarbonImmutable::now()->addDays(7)])
            ->involvingLecturer($lecturer->id)
            ->count();

        return $this->allowed($user, [
            [Feature::Supervisions, $this->card('supervisedStudents', $assignments->pluck('thesis_id')->unique()->count(), route('dosen.supervisions.index', absolute: false), 'default')],
            [Feature::ApprovalRequests, $this->card('draftsToReview', $drafts, route('dosen.approval-requests.index', absolute: false), $drafts > 0 ? 'attention' : 'success')],
            [Feature::Conversations, $this->card('unreadMessages', $this->unread(Conversation::query()->whereIn('supervisor_assignment_id', $assignments->pluck('id')), $user), route('dosen.conversations.index', absolute: false), 'default')],
            [Feature::MySchedules, $this->card('upcomingSchedules', $upcoming, route('dosen.schedules.index', absolute: false), 'default')],
        ]);
    }

    /**
     * @return list<Card>
     */
    private function student(User $user, Student $student): array
    {
        $thesis = $student->activeThesis;
        $now = CarbonImmutable::now();
        [$stage, $page] = $this->studentStage($thesis);
        $period = $thesis?->supervisionPeriodStatus($now);

        $cards = [
            [Feature::Theses, $this->card('stage', $stage, route($page, absolute: false), 'default')],
        ];

        if ($thesis !== null && $period !== null) {
            $cards[] = [Feature::TitleSubmissions, $this->card(
                'supervisionDeadline',
                ($period === SupervisionPeriodStatus::OnTrack ? $thesis->supervisionDeadline() : $thesis->extensionDeadline())?->toIso8601String(),
                route('mahasiswa.title.show', absolute: false),
                $period === SupervisionPeriodStatus::OnTrack ? 'default' : 'attention',
            )];
        }

        if ($thesis !== null) {
            $cards[] = [Feature::StudentSupervisions, $this->card('unreadMessages', $this->unread($thesis->conversations(), $user), route('mahasiswa.supervision.show', absolute: false), 'default')];
        }

        return $this->allowed($user, $cards);
    }

    /**
     * The step the student is at and the page that handles it.
     *
     * @return array{0: string, 1: string}
     */
    private function studentStage(?Thesis $thesis): array
    {
        if ($thesis === null) {
            return ['no_title', 'mahasiswa.title.show'];
        }

        if (! $thesis->hasApprovedTitle()) {
            return ['title_pending', 'mahasiswa.title.show'];
        }

        $graduated = $thesis->registrations()
            ->whereHas('graduationDecision', fn ($query) => $query->whereNotNull('published_at'))
            ->exists();

        return match (true) {
            $graduated => ['graduated', 'mahasiswa.yudisium.show'],
            $thesis->hasCompletedFinalDefense() => ['yudisium', 'mahasiswa.yudisium.show'],
            $thesis->latestFinalDefenseResult()?->outcome === ExaminationOutcome::PassedWithRevision => ['revision', 'mahasiswa.revision.show'],
            $thesis->hasPassedProposalSeminar() && $thesis->studyProgram->level->requiresProposalSeminar() => ['final_defense', 'mahasiswa.final-defense.show'],
            default => ['supervision', 'mahasiswa.supervision.show'],
        };
    }

    /**
     * @param  list<int>  $programIds
     * @return Builder<Registration>
     */
    private function registrations(array $programIds, ApprovalStage ...$types): Builder
    {
        return Registration::query()->whereHas('activityPeriod', fn ($query) => $query
            ->whereIn('study_program_id', $programIds)
            ->when($types !== [], fn ($query) => $query->whereIn('type', $types)));
    }

    /**
     * @param  Builder<Conversation>|HasMany<Conversation, Thesis>  $conversations
     */
    private function unread($conversations, User $user): int
    {
        return $conversations->get()->sum(fn (Conversation $conversation): int => $this->conversations->unreadCount($conversation, $user));
    }

    /**
     * A count card that asks for attention while anything is waiting.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  array<string, string>  $parameters
     * @return Card
     */
    private function count(string $key, Builder $query, string $routeName, array $parameters = []): array
    {
        $value = $query->count();

        return $this->card($key, $value, route($routeName, $parameters, absolute: false), $value > 0 ? 'attention' : 'success');
    }

    /**
     * @param  'default'|'attention'|'success'  $tone
     * @return Card
     */
    private function card(string $key, int|string|null $value, string $href, string $tone = 'default'): array
    {
        return ['key' => $key, 'value' => $value, 'href' => $href, 'tone' => $tone];
    }

    /**
     * Keep the cards whose page the user may open.
     *
     * @param  list<array{0: Feature, 1: Card}>  $cards
     * @return list<Card>
     */
    private function allowed(User $user, array $cards): array
    {
        return array_values(array_map(
            fn (array $entry): array => $entry[1],
            array_filter($cards, fn (array $entry): bool => $user->can($entry[0]->permission())),
        ));
    }
}
