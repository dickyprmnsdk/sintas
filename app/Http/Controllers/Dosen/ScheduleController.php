<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Schedule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Jadwal Saya: published seminars and defenses where the lecturer is a
 * supervisor, or an examiner of a final defense. Upcoming ones come first.
 */
class ScheduleController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $lecturerId = $request->user()->lecturer->id ?? 0;

        $schedules = Schedule::query()
            ->whereNotNull('published_at')
            ->involvingLecturer($lecturerId)
            ->when($search !== '', fn ($query) => $query->whereHas('registration.thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->with([
                'room:id,name,location',
                'registration.activityPeriod:id,type',
                'registration.thesis.student:id,nim,name',
                'registration.thesis.activeSupervisorAssignments',
                'registration.thesis.activeExaminerAssignments',
            ])
            ->orderByRaw('ends_at < ?', [now()])
            ->orderBy('starts_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(function (Schedule $schedule) use ($lecturerId): array {
                $thesis = $schedule->registration->thesis;
                $supervision = $thesis->activeSupervisorAssignments->firstWhere('lecturer_id', $lecturerId);
                $examination = $schedule->registration->examiners()->firstWhere('lecturer_id', $lecturerId);

                return [
                    'id' => $schedule->id,
                    'type' => $schedule->registration->activityPeriod->type->value,
                    'student' => ['name' => $thesis->student->name, 'nim' => $thesis->student->nim],
                    'thesis_title' => $thesis->title,
                    'starts_at' => $schedule->starts_at->toIso8601String(),
                    'ends_at' => $schedule->ends_at->toIso8601String(),
                    'room' => $schedule->room?->name,
                    'location' => $schedule->room?->location,
                    'meeting_url' => $schedule->meeting_url,
                    'role' => $examination !== null
                        ? ['kind' => 'examiner', 'position' => $examination->position]
                        : ['kind' => 'supervisor', 'position' => $supervision?->position],
                    'is_past' => $schedule->ends_at->isPast(),
                    'presentation_url' => $schedule->registration->presentation_path === null ? null : route('registrations.presentation.download', $schedule->registration, absolute: false),
                ];
            });

        return Inertia::render('dosen/schedules/index', [
            'schedules' => $schedules,
            'filters' => $request->filters(),
        ]);
    }
}
