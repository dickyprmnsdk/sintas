<?php

namespace App\Services\Sevima;

use App\Enums\Role;
use App\Enums\SyncStatus;
use App\Models\AcademicSnapshot;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Sevima\Data\SevimaAcademicRecord;
use App\Services\Sevima\Data\SevimaLecturer;
use App\Services\Sevima\Data\SevimaStudent;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies SEVIMA data into SINTASI's master tables.
 *
 * Records are upserted by their SEVIMA id (or claimed from a matching manual
 * record), so repeated runs never duplicate people. Only master and academic
 * data is written; titles, chats, grades, and thesis history are untouched.
 * Each record is processed on its own so one bad record does not stop the run.
 */
class SevimaSynchronizer
{
    /**
     * @var array<string, array<string, int>>
     */
    private array $stats = [];

    /**
     * @var list<array{message: string, params: array<string, string>}>
     */
    private array $failures = [];

    private int $failureCount = 0;

    public function __construct(private readonly SevimaClient $client) {}

    public function run(SyncRun $syncRun): void
    {
        $this->stats = [
            'study_programs' => ['created' => 0, 'updated' => 0],
            'lecturers' => ['created' => 0, 'updated' => 0],
            'students' => ['created' => 0, 'updated' => 0],
            'accounts' => ['created' => 0, 'linked' => 0],
            'academic_snapshots' => ['created' => 0, 'unchanged' => 0],
        ];
        $this->failures = [];
        $this->failureCount = 0;

        $syncRun->update([
            'status' => SyncStatus::Running,
            'is_demo' => $this->client->isDemo(),
            'started_at' => CarbonImmutable::now(),
            'error_message' => null,
        ]);

        $programIdsByCode = $this->syncStudyPrograms();
        $this->syncLecturers($programIdsByCode);
        $studentIdsBySevimaId = $this->syncStudents($programIdsByCode);
        $this->syncAcademicRecords($syncRun, $studentIdsBySevimaId);

        $syncRun->update([
            'status' => $this->failureCount === 0 ? SyncStatus::Succeeded : SyncStatus::PartiallyFailed,
            'finished_at' => CarbonImmutable::now(),
            'stats' => $this->stats,
            'failures' => $this->failures,
        ]);
    }

    /**
     * @return array<string, int> program code => study program id
     */
    private function syncStudyPrograms(): array
    {
        foreach ($this->client->studyPrograms() as $source) {
            $studyProgram = StudyProgram::query()->where('sevima_id', $source->sevimaId)->first()
                ?? StudyProgram::query()->whereNull('sevima_id')->where('code', $source->code)->first()
                ?? new StudyProgram;

            $studyProgram->fill([
                'sevima_id' => $source->sevimaId,
                'code' => $source->code,
                'name' => $source->name,
                'level' => $source->level,
            ]);

            $this->saveCounting($studyProgram, 'study_programs');
        }

        return StudyProgram::query()->pluck('id', 'code')->all();
    }

    /**
     * @param  array<string, int>  $programIdsByCode
     */
    private function syncLecturers(array $programIdsByCode): void
    {
        foreach ($this->client->lecturers() as $source) {
            $this->attempt($source->nip ?? $source->nidn ?? $source->sevimaId, function () use ($source, $programIdsByCode): void {
                $lecturer = $this->findLecturer($source);

                $lecturer->fill([
                    'sevima_id' => $source->sevimaId,
                    'nip' => $source->nip,
                    'nidn' => $source->nidn,
                    'name' => $source->name,
                    'study_program_id' => $source->studyProgramCode !== null
                        ? ($programIdsByCode[$source->studyProgramCode] ?? null)
                        : null,
                ]);

                $this->saveCounting($lecturer, 'lecturers');

                $username = $source->nip ?? $source->nidn;

                if ($username !== null) {
                    $this->ensureAccount($lecturer, $username, $source->name, $source->email, Role::Dosen, $source->photoUrl);
                }
            });
        }
    }

    /**
     * @param  array<string, int>  $programIdsByCode
     * @return array<string, int> SEVIMA id => student id
     */
    private function syncStudents(array $programIdsByCode): array
    {
        foreach ($this->client->students() as $source) {
            $this->attempt($source->nim, function () use ($source, $programIdsByCode): void {
                $studyProgramId = $programIdsByCode[$source->studyProgramCode] ?? null;

                if ($studyProgramId === null) {
                    $this->recordFailure('sync.failures.unknownStudyProgram', [
                        'record' => $source->nim,
                        'code' => $source->studyProgramCode,
                    ]);

                    return;
                }

                $student = $this->findStudent($source, $studyProgramId);

                $student->fill([
                    'sevima_id' => $source->sevimaId,
                    'study_program_id' => $studyProgramId,
                    'nim' => $source->nim,
                    'name' => $source->name,
                    'entry_year' => $source->entryYear,
                ]);

                $this->saveCounting($student, 'students');
                $this->ensureAccount($student, $source->nim, $source->name, $source->email, Role::Mahasiswa, $source->photoUrl);
            });
        }

        return Student::query()->whereNotNull('sevima_id')->pluck('id', 'sevima_id')->all();
    }

    /**
     * @param  array<string, int>  $studentIdsBySevimaId
     */
    private function syncAcademicRecords(SyncRun $syncRun, array $studentIdsBySevimaId): void
    {
        foreach ($this->client->academicRecords() as $source) {
            $studentId = $studentIdsBySevimaId[$source->studentSevimaId] ?? null;

            if ($studentId === null) {
                $this->recordFailure('sync.failures.unknownStudent', ['record' => $source->studentSevimaId]);

                continue;
            }

            $this->attempt($source->studentSevimaId, function () use ($syncRun, $studentId, $source): void {
                $latest = AcademicSnapshot::query()
                    ->where('student_id', $studentId)
                    ->latest('synced_at')
                    ->latest('id')
                    ->first();

                if ($latest !== null && $this->snapshotMatches($latest, $source)) {
                    /* The source confirmed these values just now, so they are fresh again. */
                    $latest->update(['synced_at' => CarbonImmutable::now()]);
                    $this->stats['academic_snapshots']['unchanged']++;

                    return;
                }

                AcademicSnapshot::create([
                    'student_id' => $studentId,
                    'sync_run_id' => $syncRun->id,
                    'gpa' => $source->gpa,
                    'credits_earned' => $source->creditsEarned,
                    'd_grades_count' => $source->dGradesCount,
                    'e_grades_count' => $source->eGradesCount,
                    'academic_status' => $source->academicStatus,
                    'financial_status' => $source->financialStatus,
                    'academic_period_code' => $source->academicPeriodCode,
                    'source_updated_at' => $source->sourceUpdatedAt,
                    'synced_at' => CarbonImmutable::now(),
                ]);

                $this->stats['academic_snapshots']['created']++;
            });
        }
    }

    private function findLecturer(SevimaLecturer $source): Lecturer
    {
        return Lecturer::query()->where('sevima_id', $source->sevimaId)->first()
            ?? Lecturer::query()
                ->whereNull('sevima_id')
                ->where(fn ($query) => $query
                    ->when($source->nip !== null, fn ($query) => $query->orWhere('nip', $source->nip))
                    ->when($source->nidn !== null, fn ($query) => $query->orWhere('nidn', $source->nidn)))
                ->when($source->nip === null && $source->nidn === null, fn ($query) => $query->whereRaw('1 = 0'))
                ->first()
            ?? new Lecturer;
    }

    private function findStudent(SevimaStudent $source, int $studyProgramId): Student
    {
        return Student::query()->where('sevima_id', $source->sevimaId)->first()
            ?? Student::query()
                ->whereNull('sevima_id')
                ->where('nim', $source->nim)
                ->where('study_program_id', $studyProgramId)
                ->first()
            ?? new Student;
    }

    /**
     * Link the person to an account, creating one with a random initial
     * password when none exists. An existing account with the same NIM/NIP
     * username is linked instead of creating a duplicate.
     */
    private function ensureAccount(Student|Lecturer $person, string $username, string $name, ?string $email, Role $role, ?string $photoUrl = null): void
    {
        if ($person->user_id !== null) {
            $person->user?->assignRole($role->value);
            $this->syncPhoto($person->user, $photoUrl);

            return;
        }

        $username = Str::lower($username);
        $user = User::query()->where('username', $username)->first();

        if ($user === null) {
            $email = $email !== null ? Str::lower($email) : null;

            if ($email === null) {
                $this->recordFailure('sync.failures.missingEmail', ['record' => $username]);

                return;
            }

            if (User::query()->where('email', $email)->exists()) {
                $this->recordFailure('sync.failures.emailTaken', ['record' => $username, 'email' => $email]);

                return;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => Str::password(24),
                'must_change_password' => true,
            ]);

            $this->stats['accounts']['created']++;
        } else {
            if ($person::query()->where('user_id', $user->id)->exists()) {
                $this->recordFailure('sync.failures.accountAlreadyLinked', ['record' => $username]);

                return;
            }

            $this->stats['accounts']['linked']++;
        }

        $user->assignRole($role->value);
        $person->user()->associate($user)->save();
        $this->syncPhoto($user, $photoUrl);
    }

    /**
     * Keep the SIAKAD Cloud photo of an account. A missing photo in the
     * source leaves the stored one as it is; the user's own upload is never
     * touched.
     */
    private function syncPhoto(?User $user, ?string $photoUrl): void
    {
        if ($user !== null && $photoUrl !== null && $user->siakad_photo_url !== $photoUrl) {
            $user->forceFill(['siakad_photo_url' => $photoUrl])->save();
        }
    }

    private function snapshotMatches(AcademicSnapshot $snapshot, SevimaAcademicRecord $source): bool
    {
        $sourceGpa = $source->gpa === null ? null : number_format($source->gpa, 2, '.', '');

        return $snapshot->gpa === $sourceGpa
            && $snapshot->credits_earned === $source->creditsEarned
            && $snapshot->d_grades_count === $source->dGradesCount
            && $snapshot->e_grades_count === $source->eGradesCount
            && $snapshot->academic_status === $source->academicStatus
            && $snapshot->financial_status === $source->financialStatus
            && $snapshot->academic_period_code === $source->academicPeriodCode;
    }

    private function saveCounting(StudyProgram|Lecturer|Student $model, string $statKey): void
    {
        if (! $model->exists) {
            $model->save();
            $this->stats[$statKey]['created']++;

            return;
        }

        if ($model->isDirty()) {
            $model->save();
            $this->stats[$statKey]['updated']++;
        }
    }

    /**
     * Run one record's import in a transaction, recording instead of
     * propagating failures specific to that record.
     *
     * @param  Closure(): void  $callback
     */
    private function attempt(string $record, Closure $callback): void
    {
        try {
            DB::transaction($callback);
        } catch (Throwable $exception) {
            report($exception);

            $this->recordFailure('sync.failures.recordError', [
                'record' => $record,
                'error' => Str::limit($exception->getMessage(), 200),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $params
     */
    private function recordFailure(string $message, array $params): void
    {
        $this->failureCount++;

        if (count($this->failures) < SyncRun::MAX_STORED_FAILURES) {
            $this->failures[] = ['message' => $message, 'params' => $params];
        }
    }
}
