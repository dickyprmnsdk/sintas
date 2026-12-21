<?php

namespace Database\Seeders;

use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Enums\SyncStatus;
use App\Models\AcademicPeriod;
use App\Models\RequirementRuleVersion;
use App\Models\StudyProgram;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\UserProgramScope;
use App\Services\Sevima\SevimaClient;
use App\Services\Sevima\SevimaSynchronizer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * The accounts below are local development accounts, not real campus
     * users. Study programs (D3 Keuangan dan Perbankan and S1 Manajemen),
     * lecturers, and students come from the demo SEVIMA sync, which also
     * links the demo accounts by NIM/NIP. Every seeded account, including the
     * ones the sync creates, signs in with the password "password".
     */
    public function run(SevimaSynchronizer $synchronizer, SevimaClient $client): void
    {
        $this->call([RolesAndPermissionsSeeder::class, MenuSeeder::class]);

        $demoAccounts = [
            ['name' => 'Administrator Demo', 'email' => 'admin@sintesa.test', 'username' => null, 'roles' => [Role::Admin], 'program' => null],
            ['name' => 'Kaprodi S1 Demo', 'email' => 'kaprodi@sintesa.test', 'username' => '198001012005011001', 'roles' => [Role::Dosen, Role::Kaprodi], 'program' => 'S1-MNJ'],
            ['name' => 'Sekprodi S1 Demo', 'email' => 'sekprodi@sintesa.test', 'username' => '198502022010012002', 'roles' => [Role::Dosen, Role::Sekprodi], 'program' => 'S1-MNJ'],
            ['name' => 'Kaprodi D3 Demo', 'email' => 'kaprodi.d3@sintesa.test', 'username' => '198107212006042005', 'roles' => [Role::Dosen, Role::Kaprodi], 'program' => 'D3-PBK'],
            ['name' => 'Sekprodi D3 Demo', 'email' => 'sekprodi.d3@sintesa.test', 'username' => '198309052009011006', 'roles' => [Role::Dosen, Role::Sekprodi], 'program' => 'D3-PBK'],
            ['name' => 'Dosen Demo', 'email' => 'dosen@sintesa.test', 'username' => '199003032015013003', 'roles' => [Role::Dosen], 'program' => null],
            ['name' => 'Mahasiswa Demo', 'email' => 'mahasiswa@sintesa.test', 'username' => '2021010001', 'roles' => [Role::Mahasiswa], 'program' => null],
        ];

        $users = [];

        foreach ($demoAccounts as $account) {
            $user = User::factory()->create([
                'name' => $account['name'],
                'email' => $account['email'],
                'username' => $account['username'],
            ]);

            $user->syncRoles(array_map(fn (Role $role): string => $role->value, $account['roles']));
            $users[] = [$user, $account['roles'], $account['program']];
        }

        AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-02-28',
        ])->activate();

        $synchronizer->run(SyncRun::create([
            'source' => 'sevima',
            'is_demo' => $client->isDemo(),
            'status' => SyncStatus::Queued,
        ]));

        /* The sync gives new accounts a random password; demo accounts all use "password". */
        User::query()->update(['password' => Hash::make('password'), 'must_change_password' => false]);

        $this->seedDemoRequirementRules();

        foreach ($users as [$user, $roles, $programCode]) {
            $scopedRoles = array_filter($roles, fn (Role $role): bool => in_array($role, UserProgramScope::SCOPED_ROLES, true));

            foreach ($scopedRoles as $scopedRole) {
                $user->programScopes()->create([
                    'study_program_id' => StudyProgram::query()->where('code', $programCode)->sole()->id,
                    'role' => $scopedRole,
                ]);
            }
        }

        /* Students at every stage of the process, so each page has data to show. */
        $this->call([DemoScenarioSeeder::class, ShowcaseJourneySeeder::class, WorkflowSeeder::class]);
    }

    /**
     * Example title-submission rules so eligibility can be demonstrated, and
     * final defense rules from Pedoman Akademik Pasal 73 (all credits done,
     * GPA at least 3.00), and yudisium rules from Pasal 80 (GPA at least
     * 2.75, no E, at most one D). Sekprodi replaces these in the UI.
     */
    private function seedDemoRequirementRules(): void
    {
        $thresholds = [
            'D3-PBK' => ['min_gpa' => 2.50, 'min_credits' => 100],
            'S1-MNJ' => ['min_gpa' => 2.75, 'min_credits' => 120],
        ];

        foreach ($thresholds as $code => $threshold) {
            $studyProgram = StudyProgram::query()->where('code', $code)->sole();
            $common = [
                'study_program_id' => $studyProgram->id,
                'version' => 1,
                'requires_financial_clearance' => true,
                'requires_active_status' => true,
                'max_data_age_days' => 7,
            ];

            RequirementRuleVersion::create([...$common, ...$threshold, 'stage' => RequirementStage::TitleSubmission]);
            RequirementRuleVersion::create([
                ...$common,
                'stage' => RequirementStage::FinalDefense,
                'min_gpa' => 3.00,
                'min_credits' => $studyProgram->level->graduationCredits(),
            ]);
            RequirementRuleVersion::create([
                ...$common,
                'stage' => RequirementStage::Yudisium,
                'min_gpa' => 2.75,
                'min_credits' => $studyProgram->level->graduationCredits(),
                'max_d_grades' => 1,
                'max_e_grades' => 0,
            ]);
        }
    }
}
