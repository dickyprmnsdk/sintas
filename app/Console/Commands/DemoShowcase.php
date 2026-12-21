<?php

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Models\ExaminationResult;
use App\Models\GraduationDecision;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\StageApproval;
use App\Models\Student;
use App\Models\Thesis;
use Database\Seeders\ShowcaseJourneySeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Demo helper: rebuilds the showcase student (Taufik Pratama) at a chosen
 * stage, so the registration form of that stage can be shown. Every earlier
 * stage is filled in; nothing after it exists. Refused in production.
 */
#[Signature('demo:showcase {tahap=lulus : sempro, sidang, revisi, yudisium, or lulus}')]
#[Description('Rebuild the showcase student ready to register for a stage (sempro, sidang, yudisium), with revision to do (revisi), or graduated (lulus)')]
class DemoShowcase extends Command
{
    public function handle(ShowcaseJourneySeeder $seeder): int
    {
        if (app()->isProduction()) {
            $this->error('demo:showcase is not available in production.');

            return self::FAILURE;
        }

        $stage = (string) $this->argument('tahap');

        if (! in_array($stage, ShowcaseJourneySeeder::STAGES, true)) {
            $this->error('Tahap harus salah satu dari: '.implode(', ', ShowcaseJourneySeeder::STAGES).'.');

            return self::FAILURE;
        }

        $student = Student::query()->where('nim', ShowcaseJourneySeeder::NIM)->first();

        if ($student === null) {
            $this->error('Mahasiswa '.ShowcaseJourneySeeder::NIM.' tidak ditemukan. Jalankan seeder demo dulu.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($student, $seeder, $stage): void {
            $this->forget($student);

            $seeder->until = $stage;
            $seeder->run();
        });

        $this->info("{$student->name} ({$student->nim}) sekarang di tahap: {$this->describe($stage)}.");

        return self::SUCCESS;
    }

    /**
     * Remove the student's theses and everything hanging off them; rows that
     * restrict deletion are removed first.
     */
    private function forget(Student $student): void
    {
        $thesisIds = Thesis::query()->where('student_id', $student->id)->pluck('id');
        $registrations = Registration::query()->whereIn('thesis_id', $thesisIds)->get();
        $scheduleIds = Schedule::query()->whereIn('registration_id', $registrations->modelKeys())->pluck('id');
        $decisionIds = $registrations->pluck('graduation_decision_id')->filter()->unique();

        ExaminationResult::query()->whereIn('schedule_id', $scheduleIds)->delete();
        Assessment::query()->whereIn('schedule_id', $scheduleIds)->delete();
        Schedule::query()->whereKey($scheduleIds)->delete();
        Registration::query()->whereKey($registrations->modelKeys())->delete();
        GraduationDecision::query()->whereKey($decisionIds)->doesntHave('registrations')->delete();
        StageApproval::query()->whereIn('thesis_id', $thesisIds)->delete();
        Thesis::query()->whereKey($thesisIds)->delete();

        $student->user?->notifications()->delete();
    }

    private function describe(string $stage): string
    {
        return match ($stage) {
            'sempro' => 'siap mendaftar Seminar Proposal',
            'sidang' => 'siap mendaftar Sidang Akhir',
            'revisi' => 'lulus sidang dengan revisi, siap mengerjakan revisi',
            'yudisium' => 'siap mendaftar Yudisium',
            default => 'lulus, SK kelulusan sudah terbit',
        };
    }
}
