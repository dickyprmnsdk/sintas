<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\ActivityPeriod;
use App\Models\GraduationDecision;
use App\Models\NumberingSequence;
use App\Models\Registration;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Numbering\NumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SK Kelulusan: the Kaprodi issues a numbered graduation decree for the
 * verified registrations of a yudisium period, then publishes it (Pedoman
 * Akademik Pasal 79). The Sekprodi, who verifies the registrations, sees
 * the decrees of their programs. Students
 * count as officially graduated only once it is published (scenario 15).
 */
class GraduationDecisionController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $kaprodiProgramIds = $request->user()->managedProgramIds(Role::Kaprodi);
        $programIds = $kaprodiProgramIds === null ? null : [...$kaprodiProgramIds, ...$request->user()->managedProgramIds(Role::Sekprodi) ?? []];

        $decisions = GraduationDecision::query()
            ->whereHas('activityPeriod', fn ($query) => $query->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds)))
            ->when($search !== '', fn ($query) => $query->where('decree_number', 'like', "%{$search}%"))
            ->with(['activityPeriod.studyProgram:id,name,level', 'registrations.thesis.student:id,nim,name'])
            ->latest('decided_on')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (GraduationDecision $decision): array => [
                'id' => $decision->id,
                'decree_number' => $decision->decree_number,
                'decided_on' => $decision->decided_on->toDateString(),
                'notes' => $decision->notes,
                'published_at' => $decision->published_at?->toIso8601String(),
                'period' => $decision->activityPeriod->name,
                'study_program' => $decision->activityPeriod->studyProgram->level->value.' '.$decision->activityPeriod->studyProgram->name,
                'students' => $decision->registrations->map(fn (Registration $registration): array => [
                    'name' => $registration->thesis->student->name,
                    'nim' => $registration->thesis->student->nim,
                    'gpa' => $registration->graduation_gpa,
                    'predicate' => $registration->graduation_predicate?->value,
                ])->values(),
            ]);

        return Inertia::render('prodi/graduation-decisions/index', [
            'decisions' => $decisions,
            'filters' => $request->filters(),
            'periods' => ActivityPeriod::query()
                ->where('type', ApprovalStage::Yudisium)
                ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds))
                ->withCount(['registrations as candidates_count' => fn ($query) => $this->candidates($query)])
                ->latest('opens_at')
                ->get()
                ->filter(fn (ActivityPeriod $period): bool => (int) $period->getAttribute('candidates_count') > 0)
                ->map(fn (ActivityPeriod $period): array => [
                    'id' => $period->id,
                    'name' => $period->name,
                    'candidates_count' => (int) $period->getAttribute('candidates_count'),
                ])
                ->values(),
            'sequenceReady' => NumberingSequence::query()->where('module', config('sintesa.graduation_sequence'))->exists(),
        ]);
    }

    /**
     * Issue a decree for every verified, not yet decreed registration of a
     * yudisium period, numbered from Manajemen Nomor Urut.
     */
    public function store(Request $request, NumberGenerator $numbers, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'activity_period_id' => ['required', 'integer', Rule::exists('activity_periods', 'id')->where('type', ApprovalStage::Yudisium->value)],
            'decided_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $period = ActivityPeriod::query()->whereKey((int) $data['activity_period_id'])->firstOrFail();

        abort_unless($request->user()->managesProgram(Role::Kaprodi, $period->study_program_id), 403);

        $module = (string) config('sintesa.graduation_sequence');

        if (NumberingSequence::query()->where('module', $module)->doesntExist()) {
            throw ValidationException::withMessages(['activity_period_id' => __('validation.custom.graduation_sequence_missing', ['module' => $module])]);
        }

        DB::transaction(function () use ($request, $period, $data, $numbers, $module, $audit): void {
            $candidates = $period->registrations()->where(fn ($query) => $this->candidates($query))->lockForUpdate()->get();

            if ($candidates->isEmpty()) {
                throw ValidationException::withMessages(['activity_period_id' => __('validation.custom.graduation_no_candidates')]);
            }

            $decision = GraduationDecision::query()->create([
                'activity_period_id' => $period->id,
                'decree_number' => $numbers->next($module, CarbonImmutable::parse($data['decided_on'])),
                'decided_on' => $data['decided_on'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $candidates->load(['thesis.student.latestAcademicSnapshot', 'thesis.studyProgram']);

            foreach ($candidates as $registration) {
                $registration->includeInGraduationDecision($decision);
            }

            $audit->record('graduation.created', $decision, $decision->decree_number, [
                'period' => $period->name,
                'registration_ids' => $candidates->modelKeys(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.graduationCreated']);

        return back();
    }

    /**
     * Publish a decree; its students become officially graduated.
     */
    public function publish(Request $request, GraduationDecision $graduationDecision, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->managesProgram(Role::Kaprodi, $graduationDecision->activityPeriod->study_program_id), 403);

        if ($graduationDecision->published_at === null) {
            $graduationDecision->update(['published_at' => CarbonImmutable::now()]);
            $audit->record('graduation.published', $graduationDecision, $graduationDecision->decree_number);

            foreach ($graduationDecision->registrations()->with('thesis.student.user')->get() as $registration) {
                $registration->thesis->student->user?->notify(new ActivityNotification('graduationPublished', [
                    'decree' => $graduationDecision->decree_number,
                ], route('mahasiswa.yudisium.show', absolute: false)));
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.graduationPublished']);

        return back();
    }

    /**
     * Withdraw an unpublished decree; its students become candidates again.
     */
    public function destroy(Request $request, GraduationDecision $graduationDecision, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->managesProgram(Role::Kaprodi, $graduationDecision->activityPeriod->study_program_id), 403);

        if ($graduationDecision->published_at !== null) {
            throw ValidationException::withMessages(['ids' => __('validation.custom.graduation_published')]);
        }

        DB::transaction(function () use ($graduationDecision, $audit): void {
            $graduationDecision->registrations()->update(['graduation_decision_id' => null, 'graduation_gpa' => null, 'graduation_predicate' => null]);
            $audit->record('graduation.deleted', $graduationDecision, $graduationDecision->decree_number);
            $graduationDecision->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.graduationDeleted']);

        return back();
    }

    /**
     * Verified registrations not yet in a decree.
     *
     * @param  Builder<Registration>|HasMany<Registration, ActivityPeriod>  $query
     */
    private function candidates($query): void
    {
        $query->where('status', RegistrationStatus::Verified)->whereNull('graduation_decision_id');
    }
}
