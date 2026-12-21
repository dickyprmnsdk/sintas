<?php

use App\Enums\EducationLevel;
use App\Enums\FinancialStatus;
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
use App\Services\Sevima\Data\SevimaStudyProgram;
use App\Services\Sevima\FakeSevimaClient;
use App\Services\Sevima\SevimaClient;
use App\Services\Sevima\SevimaSynchronizer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * A SEVIMA client returning exactly the given records.
 *
 * @param  list<SevimaStudyProgram>  $studyPrograms
 * @param  list<SevimaLecturer>  $lecturers
 * @param  list<SevimaStudent>  $students
 * @param  list<SevimaAcademicRecord>  $academicRecords
 */
function sevimaClientReturning(array $studyPrograms = [], array $lecturers = [], array $students = [], array $academicRecords = []): SevimaClient
{
    return new class($studyPrograms, $lecturers, $students, $academicRecords) implements SevimaClient
    {
        public function __construct(
            private array $studyPrograms,
            private array $lecturers,
            private array $students,
            private array $academicRecords,
        ) {}

        public function isDemo(): bool
        {
            return true;
        }

        public function studyPrograms(): iterable
        {
            return $this->studyPrograms;
        }

        public function lecturers(): iterable
        {
            return $this->lecturers;
        }

        public function students(): iterable
        {
            return $this->students;
        }

        public function academicRecords(): iterable
        {
            return $this->academicRecords;
        }
    };
}

function runSync(?SevimaClient $client = null): SyncRun
{
    test()->seed(RolesAndPermissionsSeeder::class);

    $syncRun = SyncRun::create(['status' => SyncStatus::Queued]);
    (new SevimaSynchronizer($client ?? new FakeSevimaClient))->run($syncRun);

    return $syncRun->refresh();
}

test('the demo sync imports programs, lecturers, students, accounts, and academic data', function () {
    $syncRun = runSync();

    expect($syncRun->status)->toBe(SyncStatus::Succeeded)
        ->and($syncRun->is_demo)->toBeTrue()
        ->and(StudyProgram::pluck('code')->sort()->values()->all())->toBe(['D3-PBK', 'S1-MNJ'])
        ->and(Lecturer::count())->toBe(15)
        ->and(Student::count())->toBe(48)
        ->and(Student::whereNull('user_id')->count())->toBe(0)
        ->and(AcademicSnapshot::count())->toBe(45)
        ->and(AcademicSnapshot::whereNull('d_grades_count')->orWhereNull('e_grades_count')->count())->toBe(0);

    $student = Student::where('nim', '2023030001')->sole();

    expect($student->user->username)->toBe('2023030001')
        ->and($student->user->must_change_password)->toBeTrue()
        ->and($student->user->hasRole(Role::Mahasiswa->value))->toBeTrue()
        ->and(Hash::check('password', $student->user->password))->toBeFalse();
});

test('running the sync again does not duplicate records or snapshots', function () {
    runSync();
    $secondRun = runSync();

    expect(Student::count())->toBe(48)
        ->and(Lecturer::count())->toBe(15)
        ->and(StudyProgram::count())->toBe(2)
        ->and(User::count())->toBe(63)
        ->and(AcademicSnapshot::count())->toBe(45)
        ->and($secondRun->stats['students'])->toBe(['created' => 0, 'updated' => 0])
        ->and($secondRun->stats['academic_snapshots'])->toBe(['created' => 0, 'unchanged' => 45]);
});

test('existing accounts with the same NIM or NIP are linked instead of duplicated', function () {
    $existing = User::factory()->create(['username' => '2021010001', 'name' => 'Nama Akun Lama']);

    $syncRun = runSync();

    $student = Student::where('nim', '2021010001')->sole();

    expect($student->user_id)->toBe($existing->id)
        ->and($existing->refresh()->name)->toBe('Nama Akun Lama')
        ->and($existing->hasRole(Role::Mahasiswa->value))->toBeTrue()
        ->and($syncRun->stats['accounts']['linked'])->toBe(1);
});

test('manually entered records are claimed by the sync instead of duplicated', function () {
    $studyProgram = StudyProgram::factory()->create(['code' => 'S1-MNJ', 'name' => 'Nama Lama']);
    $lecturer = Lecturer::factory()->for($studyProgram)->create(['nip' => '198001012005011001', 'nidn' => null]);

    runSync();

    expect($studyProgram->refresh()->sevima_id)->toBe('demo-prodi-s1-mnj')
        ->and($studyProgram->name)->toBe('Manajemen')
        ->and($lecturer->refresh()->sevima_id)->not->toBeNull()
        ->and(StudyProgram::count())->toBe(2)
        ->and(Lecturer::count())->toBe(15);
});

test('a changed academic record adds a new snapshot and keeps the old one', function () {
    $program = new SevimaStudyProgram('p-1', 'S1-MNJ', 'Manajemen', EducationLevel::S1);
    $student = new SevimaStudent('m-1', '2021010099', 'Andi Saputra', '2021010099@mhs.test', 'S1-MNJ', 2021);
    $record = fn (float $gpa) => new SevimaAcademicRecord('m-1', $gpa, 120, 'aktif', FinancialStatus::Cleared, '20261', now());

    runSync(sevimaClientReturning([$program], [], [$student], [$record(3.10)]));
    runSync(sevimaClientReturning([$program], [], [$student], [$record(3.25)]));

    $snapshots = Student::where('nim', '2021010099')->sole()->academicSnapshots()->orderBy('id')->pluck('gpa')->all();

    expect($snapshots)->toBe(['3.10', '3.25']);
});

test('records that cannot be imported are reported without stopping the run', function () {
    $program = new SevimaStudyProgram('p-1', 'S1-MNJ', 'Manajemen', EducationLevel::S1);
    User::factory()->create(['email' => 'dipakai@mhs.test']);

    $syncRun = runSync(sevimaClientReturning(
        [$program],
        [],
        [
            new SevimaStudent('m-1', '2021010001', 'Prodi Tidak Dikenal', null, 'XX-999', 2021),
            new SevimaStudent('m-2', '2021010002', 'Email Dipakai', 'dipakai@mhs.test', 'S1-MNJ', 2021),
            new SevimaStudent('m-3', '2021010003', 'Data Lengkap', 'lengkap@mhs.test', 'S1-MNJ', 2021),
        ],
        [new SevimaAcademicRecord('m-404', 3.0, 100, 'aktif', FinancialStatus::Cleared, '20261', now())],
    ));

    expect($syncRun->status)->toBe(SyncStatus::PartiallyFailed)
        ->and(collect($syncRun->failures)->pluck('message')->all())->toBe([
            'sync.failures.unknownStudyProgram',
            'sync.failures.emailTaken',
            'sync.failures.unknownStudent',
        ])
        ->and(Student::where('nim', '2021010003')->sole()->user_id)->not->toBeNull()
        ->and(Student::where('nim', '2021010002')->sole()->user_id)->toBeNull();
});

test('the sync keeps the SIAKAD Cloud photo of an account', function () {
    $program = new SevimaStudyProgram('p-1', 'S1-MNJ', 'Manajemen', EducationLevel::S1);
    $student = new SevimaStudent('m-1', '2021010099', 'Andi Saputra', '2021010099@mhs.test', 'S1-MNJ', 2021, 'https://siakad.example.test/foto/m-1.jpg');

    runSync(sevimaClientReturning(studyPrograms: [$program], students: [$student]));

    expect(User::where('username', '2021010099')->sole()->avatar)->toBe('https://siakad.example.test/foto/m-1.jpg');
});

test('a sync confirms unchanged academic data as fresh again', function () {
    runSync();
    $this->travel(30)->days();
    runSync();

    expect(AcademicSnapshot::count())->toBe(45)
        ->and(AcademicSnapshot::where('synced_at', '<', now()->subDay())->count())->toBe(0);
});
