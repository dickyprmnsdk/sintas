<?php

namespace App\Services\Scheduling;

use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\Schedule;
use Carbon\CarbonInterface;

/**
 * Finds what a proposed time slot clashes with: the same room, a lecturer
 * who takes part in another seminar/defense, or the same student. Both
 * draft and published schedules count, so nobody is double-booked.
 */
class ScheduleConflicts
{
    /**
     * Human-readable clashes, empty when the slot is free.
     *
     * @return list<string>
     */
    public function find(Registration $registration, CarbonInterface $start, CarbonInterface $end, ?int $roomId, ?int $ignoreScheduleId = null): array
    {
        $overlapping = Schedule::query()
            ->overlapping($start, $end)
            ->when($ignoreScheduleId !== null, fn ($query) => $query->whereKeyNot($ignoreScheduleId))
            ->with(['room:id,name', 'registration.activityPeriod:id,type', 'registration.thesis.student:id,name'])
            ->get();

        $conflicts = [];
        $lecturerIds = $this->participantsOf($registration);

        foreach ($overlapping as $other) {
            $timezone = (string) config('sintesa.display_timezone');
            $time = $other->starts_at->copy()->setTimezone($timezone)->format('d/m H:i').'–'.$other->ends_at->copy()->setTimezone($timezone)->format('H:i');
            $otherStudent = $other->registration->thesis->student->name;

            if ($roomId !== null && $other->room_id === $roomId) {
                $conflicts[] = __('validation.custom.schedule_room_conflict', ['room' => $other->room->name ?? '', 'time' => $time, 'student' => $otherStudent]);
            }

            if ($other->registration->thesis_id === $registration->thesis_id) {
                $conflicts[] = __('validation.custom.schedule_student_conflict', ['time' => $time]);
            }

            $shared = array_intersect($lecturerIds, $this->participantsOf($other->registration));

            foreach (Lecturer::query()->whereKey($shared)->pluck('name') as $name) {
                $conflicts[] = __('validation.custom.schedule_lecturer_conflict', ['lecturer' => $name, 'time' => $time, 'student' => $otherStudent]);
            }
        }

        return array_values(array_unique($conflicts));
    }

    /**
     * @return list<int>
     */
    public function participantsOf(Registration $registration): array
    {
        return $registration->thesis->participantLecturerIds($registration->activityPeriod->type);
    }
}
