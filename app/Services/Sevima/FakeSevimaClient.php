<?php

namespace App\Services\Sevima;

use App\Enums\EducationLevel;
use App\Enums\FinancialStatus;
use App\Services\Sevima\Data\SevimaAcademicRecord;
use App\Services\Sevima\Data\SevimaLecturer;
use App\Services\Sevima\Data\SevimaStudent;
use App\Services\Sevima\Data\SevimaStudyProgram;
use Carbon\CarbonImmutable;

/**
 * Synthetic SEVIMA data for demonstrations and development.
 *
 * The data is deterministic so repeated syncs return the same people, and it
 * deliberately includes students who fail requirements (low GPA, outstanding
 * fees) or have no academic data, to exercise eligibility checks. It never
 * represents real campus records.
 */
class FakeSevimaClient implements SevimaClient
{
    /**
     * Program code => [SEVIMA id, name, level, NIM program digits, entry year, student count].
     *
     * @var array<string, array{0: string, 1: string, 2: EducationLevel, 3: string, 4: int, 5: int}>
     */
    private const PROGRAMS = [
        'D3-PBK' => ['demo-prodi-d3-pbk', 'Keuangan dan Perbankan', EducationLevel::D3, '03', 2023, 15],
        'S1-MNJ' => ['demo-prodi-s1-mnj', 'Manajemen', EducationLevel::S1, '01', 2021, 30],
    ];

    /**
     * NIP, NIDN, name, home program. The first three match the seeded
     * Kaprodi, Sekprodi, and Dosen demo accounts so they get linked.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const LECTURERS = [
        ['198001012005011001', '0401018001', 'Dr. Ahmad Fauzi, S.E., M.M.', 'S1-MNJ'],
        ['198502022010012002', '0402028501', 'Siti Nurhaliza, S.E., M.Si.', 'S1-MNJ'],
        ['199003032015013003', '0403039001', 'Budi Santoso, S.E., M.M.', 'S1-MNJ'],
        ['197804142003121004', '0414047801', 'Dr. Hendra Gunawan, S.E., M.Si.', 'S1-MNJ'],
        ['198107212006042005', '0421078101', 'Dewi Lestari, S.E., M.M.', 'D3-PBK'],
        ['198309052009011006', '0405098301', 'Rizky Pratama, S.E., M.Ak.', 'D3-PBK'],
        ['197512102001122007', '0410127501', 'Prof. Dr. Sri Wahyuni, S.E., M.S.', 'S1-MNJ'],
        ['198612182011011008', '0418128601', 'Agus Setiawan, S.E., M.M.', 'S1-MNJ'],
        ['198904272014042009', '0427048901', 'Ratna Sari, S.E., M.Si.', 'S1-MNJ'],
        ['198202092007011010', '0409028201', 'Yusuf Hidayat, S.E., M.M.', 'D3-PBK'],
        ['197910302004122011', '0430107901', 'Dr. Lina Marlina, S.E., M.M.', 'S1-MNJ'],
        ['199105112016011012', '0411059101', 'Fajar Nugroho, S.E., M.Ak.', 'S1-MNJ'],
        ['198708232012042013', '0423088701', 'Intan Permatasari, S.E., M.M.', 'D3-PBK'],
        ['198411162010011014', '0416118401', 'Wahyu Hidayatullah, S.E., M.Si.', 'S1-MNJ'],
        ['197706252002122015', '0425067701', 'Dr. Nur Aini, S.E., M.M.', 'S1-MNJ'],
    ];

    /**
     * Named students who start from zero and meet every academic
     * requirement up to the final defense, for walkthroughs and screenshots:
     * NIM, name, program code, entry year, GPA, credits.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int, 4: float, 5: int}>
     */
    private const NAMED_STUDENTS = [
        ['2021010031', 'Rendy Alamsyah', 'S1-MNJ', 2021, 3.45, 146],
        ['2021010032', 'Repa Beni', 'S1-MNJ', 2021, 3.38, 145],
        ['2023030016', 'Lita Listiani', 'D3-PBK', 2023, 3.40, 108],
    ];

    /**
     * @var list<string>
     */
    private const FIRST_NAMES = [
        'Andi', 'Putri', 'Rizky', 'Nabila', 'Dimas', 'Aulia', 'Fajar', 'Salsabila', 'Bayu', 'Anisa',
        'Ilham', 'Dinda', 'Reza', 'Ayu', 'Arif', 'Nurul', 'Galih', 'Citra', 'Hafiz', 'Melati',
        'Yoga', 'Indah', 'Farhan', 'Wulan', 'Rendi', 'Siti', 'Taufik', 'Kartika', 'Bagas', 'Laras',
    ];

    /**
     * @var list<string>
     */
    private const LAST_NAMES = [
        'Saputra', 'Lestari', 'Pratama', 'Rahmawati', 'Hidayat', 'Kusuma', 'Nugroho', 'Wulandari', 'Siregar', 'Permana',
        'Nasution', 'Handayani', 'Firmansyah', 'Anggraini', 'Ramadhan', 'Susanti', 'Kurniawan', 'Maharani', 'Harahap', 'Setiawan',
        'Maulana', 'Puspita', 'Gunawan', 'Fitriani', 'Hakim', 'Safitri', 'Simanjuntak', 'Utami', 'Wibowo', 'Syahputra',
    ];

    private const ACADEMIC_PERIOD_CODE = '20261';

    public function isDemo(): bool
    {
        return true;
    }

    public function studyPrograms(): iterable
    {
        foreach (self::PROGRAMS as $code => [$sevimaId, $name, $level]) {
            yield new SevimaStudyProgram($sevimaId, $code, $name, $level);
        }
    }

    public function lecturers(): iterable
    {
        foreach (self::LECTURERS as [$nip, $nidn, $name, $programCode]) {
            yield new SevimaLecturer(
                sevimaId: "demo-dosen-{$nidn}",
                nip: $nip,
                nidn: $nidn,
                name: $name,
                email: "{$nidn}@dosen.demo.sintesa.test",
                studyProgramCode: $programCode,
            );
        }
    }

    public function students(): iterable
    {
        foreach ($this->studentRows() as $row) {
            yield new SevimaStudent(
                sevimaId: "demo-mhs-{$row['nim']}",
                nim: $row['nim'],
                name: $row['name'],
                email: "{$row['nim']}@mhs.demo.sintesa.test",
                studyProgramCode: $row['program_code'],
                entryYear: $row['entry_year'],
            );
        }
    }

    public function academicRecords(): iterable
    {
        $now = CarbonImmutable::now();

        foreach (self::NAMED_STUDENTS as [$nim, , , , $gpa, $credits]) {
            yield new SevimaAcademicRecord(
                studentSevimaId: "demo-mhs-{$nim}",
                gpa: $gpa,
                creditsEarned: $credits,
                academicStatus: 'aktif',
                financialStatus: FinancialStatus::Cleared,
                academicPeriodCode: self::ACADEMIC_PERIOD_CODE,
                sourceUpdatedAt: $now,
                dGradesCount: 0,
                eGradesCount: 0,
            );
        }

        foreach ($this->studentRows() as $index => $row) {
            if ($row['is_named']) {
                continue;
            }

            // Every 13th student has no academic data yet ("cannot be verified").
            if ($index % 13 === 12) {
                continue;
            }

            yield new SevimaAcademicRecord(
                studentSevimaId: "demo-mhs-{$row['nim']}",
                gpa: $index % 11 === 5 ? 2.35 : round(2.6 + (($index * 37) % 130) / 100, 2),
                creditsEarned: $this->creditsFor($row['level'], $index),
                academicStatus: $index % 19 === 10 ? 'cuti' : 'aktif',
                financialStatus: match (true) {
                    $index % 17 === 8 => null,
                    $index % 7 === 3 => FinancialStatus::Outstanding,
                    default => FinancialStatus::Cleared,
                },
                academicPeriodCode: self::ACADEMIC_PERIOD_CODE,
                sourceUpdatedAt: $now,
                dGradesCount: match (true) {
                    $index % 9 === 4 => 2,
                    $index % 4 === 1 => 1,
                    default => 0,
                },
                eGradesCount: $index % 23 === 7 ? 1 : 0,
            );
        }
    }

    /**
     * @return list<array{nim: string, name: string, program_code: string, level: EducationLevel, entry_year: int, is_named: bool}>
     */
    private function studentRows(): array
    {
        $rows = [];

        foreach (self::PROGRAMS as $code => [, , $level, $nimDigits, $entryYear, $count]) {
            for ($sequence = 1; $sequence <= $count; $sequence++) {
                $index = count($rows);

                $rows[] = [
                    'nim' => sprintf('%d%s%04d', $entryYear, $nimDigits, $sequence),
                    'name' => self::FIRST_NAMES[$index % count(self::FIRST_NAMES)].' '
                        .self::LAST_NAMES[($index * 7) % count(self::LAST_NAMES)],
                    'program_code' => $code,
                    'level' => $level,
                    'entry_year' => $entryYear,
                    'is_named' => false,
                ];
            }
        }

        /* Appended last so the generated students keep their data. */
        foreach (self::NAMED_STUDENTS as [$nim, $name, $code, $entryYear]) {
            $rows[] = [
                'nim' => $nim,
                'name' => $name,
                'program_code' => $code,
                'level' => self::PROGRAMS[$code][2],
                'entry_year' => $entryYear,
                'is_named' => true,
            ];
        }

        return $rows;
    }

    private function creditsFor(EducationLevel $level, int $index): int
    {
        return match ($level) {
            EducationLevel::D3 => 90 + ($index * 3) % 24,
            EducationLevel::S1 => 110 + ($index * 5) % 38,
        };
    }
}
