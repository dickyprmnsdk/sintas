<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Demo helper: lists seminar/defense schedules without a result, or moves a
 * student's schedule to three hours ago so it counts as already held and
 * can be scored and finalized right away. Refused in production.
 */
#[Signature('demo:timeskip {nim? : NIM of the student whose schedule is moved}')]
#[Description('List schedules without a result, or move a student\'s schedule into the past for a demo')]
class DemoTimeskip extends Command
{
    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('demo:timeskip is not available in production.');

            return self::FAILURE;
        }

        $nim = $this->argument('nim');

        if (! is_string($nim) || $nim === '') {
            $this->listSchedules();

            return self::SUCCESS;
        }

        $schedule = Schedule::query()
            ->whereHas('registration.thesis.student', fn ($query) => $query->where('nim', $nim))
            ->doesntHave('result')
            ->latest('id')
            ->first();

        if ($schedule === null) {
            $this->error("No schedule without a result for NIM {$nim}.");

            return self::FAILURE;
        }

        if ($schedule->published_at === null) {
            $this->warn('This schedule is not published yet: publish it in Jadwal Seminar & Sidang first.');

            return self::FAILURE;
        }

        $schedule->update(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);

        $this->info("Schedule {$schedule->id} now starts ".$schedule->starts_at->setTimezone((string) config('sintesa.display_timezone'))->format('d/m/Y H:i').'.');

        return self::SUCCESS;
    }

    private function listSchedules(): void
    {
        $timezone = (string) config('sintesa.display_timezone');

        $this->table(['ID', 'NIM', 'Student', 'Type', 'Starts', 'Status'], Schedule::query()
            ->with(['registration.thesis.student', 'registration.activityPeriod'])
            ->doesntHave('result')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Schedule $schedule): array => [
                $schedule->id,
                $schedule->registration->thesis->student->nim,
                $schedule->registration->thesis->student->name,
                $schedule->registration->activityPeriod->type->value,
                $schedule->starts_at->setTimezone($timezone)->format('d/m/Y H:i'),
                $schedule->published_at === null ? 'draft' : 'published',
            ])
            ->all());
    }
}
