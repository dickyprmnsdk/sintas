<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Feature;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\StoreScheduleRequest;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Jadwal: the Sekprodi schedules verified registrations of their programs,
 * then publishes the schedule to the student and lecturers.
 */
class ScheduleController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $state = $request->validate([
            'state' => ['nullable', Rule::in(['unscheduled', 'draft', 'published'])],
        ])['state'] ?? 'unscheduled';
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);

        $registrations = $this->verifiedRegistrations($programIds)
            ->when($state === 'unscheduled', fn ($query) => $query->doesntHave('schedule'))
            ->when($state === 'draft', fn ($query) => $query->whereHas('schedule', fn ($query) => $query->whereNull('published_at')))
            ->when($state === 'published', fn ($query) => $query->whereHas('schedule', fn ($query) => $query->whereNotNull('published_at')))
            ->when($search !== '', fn ($query) => $query->whereHas('thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->oldest('verified_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Registration $registration): array => $this->present($registration));

        return Inertia::render('prodi/schedules/index', [
            'registrations' => $registrations,
            'filters' => [...$request->filters(), 'state' => $state],
            'rooms' => Room::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'meeting_url']),
            'noticeDays' => (int) config('sintesa.schedule_notice_days'),
            'awaiting' => $request->user()->can(Feature::Schedules->permission(Feature::Create))
                ? $this->verifiedRegistrations($programIds)
                    ->doesntHave('schedule')
                    ->oldest('verified_at')
                    ->get()
                    ->map(fn (Registration $registration): array => $this->present($registration))
                    ->values()
                : [],
        ]);
    }

    /**
     * Verified seminar and defense registrations of the given programs.
     *
     * @param  list<int>|null  $programIds  null for every program
     * @return Builder<Registration>
     */
    private function verifiedRegistrations(?array $programIds): Builder
    {
        return Registration::query()
            ->where('status', RegistrationStatus::Verified)
            ->whereHas('activityPeriod', fn ($query) => $query
                ->whereIn('type', ApprovalStage::activities())
                ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds)))
            ->with([
                'activityPeriod:id,name,type,study_program_id',
                'thesis.student:id,nim,name',
                'thesis.activeSupervisorAssignments.lecturer:id,name',
                'thesis.activeExaminerAssignments.lecturer:id,name',
                'schedule.room:id,name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'type' => $registration->activityPeriod->type->value,
            'period' => $registration->activityPeriod->name,
            'student' => [
                'name' => $registration->thesis->student->name,
                'nim' => $registration->thesis->student->nim,
            ],
            'thesis_title' => $registration->thesis->title,
            'participants' => $this->participants($registration),
            'presentation_url' => $registration->presentation_path === null ? null : route('registrations.presentation.download', $registration, absolute: false),
            'needs_examiners' => count($this->participants($registration)) < count($registration->activityPeriod->type->assessingSupervisorPositions()) + count($registration->activityPeriod->type->examinerPositions()),
            'schedule' => $registration->schedule === null ? null : [
                'id' => $registration->schedule->id,
                'starts_at' => $registration->schedule->starts_at->toIso8601String(),
                'ends_at' => $registration->schedule->ends_at->toIso8601String(),
                'room_id' => $registration->schedule->room_id,
                'room' => $registration->schedule->room?->name,
                'meeting_url' => $registration->schedule->meeting_url,
                'notes' => $registration->schedule->notes,
                'published_at' => $registration->schedule->published_at?->toIso8601String(),
            ],
        ];
    }

    /**
     * Create or move the schedule of a verified registration. Moving a
     * published schedule tells everyone again.
     */
    public function store(StoreScheduleRequest $request, Registration $registration, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $registration, $audit): void {
            $schedule = $registration->schedule ?? new Schedule(['registration_id' => $registration->id, 'created_by' => $request->user()->id]);
            $isMove = $schedule->exists;

            $schedule->fill([
                'starts_at' => $request->startsAt(),
                'ends_at' => $request->endsAt(),
                'room_id' => $request->validated('room_id'),
                'meeting_url' => $request->validated('meeting_url'),
                'notes' => $request->validated('notes'),
            ]);

            $changes = $audit->changesOf($schedule);
            $schedule->save();

            $student = $registration->thesis->student;
            $audit->record($isMove ? 'schedule.updated' : 'schedule.created', $schedule, "{$student->nim} · {$student->name}", $changes);

            if ($isMove && $schedule->published_at !== null) {
                $this->notifyParticipants($registration, 'scheduleChanged');
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.scheduleSaved']);

        return back();
    }

    /**
     * Publish a schedule to the student and the lecturers taking part.
     */
    public function publish(Request $request, Schedule $schedule, AuditLogger $audit): RedirectResponse
    {
        $registration = $schedule->registration;

        abort_unless($request->user()->managesProgram(Role::Sekprodi, $registration->activityPeriod->study_program_id), 403);

        if ($schedule->published_at === null && $schedule->starts_at->lt(Schedule::earliestAnnouncedStart())) {
            throw ValidationException::withMessages(['schedule' => __('validation.custom.schedule_notice_too_short', ['days' => config('sintesa.schedule_notice_days')])]);
        }

        if ($schedule->published_at === null) {
            $schedule->update(['published_at' => CarbonImmutable::now()]);

            $student = $registration->thesis->student;
            $audit->record('schedule.published', $schedule, "{$student->nim} · {$student->name}");

            $this->notifyParticipants($registration, 'schedulePublished');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.schedulePublished']);

        return back();
    }

    /**
     * The panel: the assessing supervisors and the examiners of the activity.
     *
     * @return list<array{role: string, position: int, name: string}>
     */
    private function participants(Registration $registration): array
    {
        $participants = $registration->thesis->activeSupervisorAssignments
            ->whereIn('position', $registration->activityPeriod->type->assessingSupervisorPositions())
            ->map(fn (SupervisorAssignment $assignment): array => ['role' => 'supervisor', 'position' => $assignment->position, 'name' => $assignment->lecturer->name])
            ->all();

        foreach ($registration->examiners() as $assignment) {
            $participants[] = ['role' => 'examiner', 'position' => $assignment->position, 'name' => $assignment->lecturer->name];
        }

        return array_values($participants);
    }

    private function notifyParticipants(Registration $registration, string $message): void
    {
        $schedule = $registration->schedule()->with('room')->firstOrFail();
        $lecturerUserIds = Lecturer::query()
            ->whereKey($registration->thesis->participantLecturerIds($registration->activityPeriod->type))
            ->whereNotNull('user_id')
            ->pluck('user_id');

        $timezone = (string) config('sintesa.display_timezone');
        $params = [
            'student' => $registration->thesis->student->name,
            'type' => $registration->activityPeriod->type->value,
            'date' => $schedule->starts_at->copy()->setTimezone($timezone)->format('d/m/Y H:i'),
            'place' => $schedule->room->name ?? 'Online',
        ];

        $page = $registration->activityPeriod->type->studentRoute();
        $registration->thesis->student->user?->notify(new ActivityNotification($message, $params, route($page, absolute: false)));

        Notification::send(
            User::query()->whereKey($lecturerUserIds)->get(),
            new ActivityNotification($message, $params, route('dosen.schedules.index', absolute: false)),
        );
    }
}
