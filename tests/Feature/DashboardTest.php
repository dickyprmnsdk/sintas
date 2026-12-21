<?php

use App\Enums\ApprovalStage;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\TitleSubmissionStatus;
use App\Models\ActivityPeriod;
use App\Models\Registration;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, array{key: string, value: mixed, href: string, tone: string}>
 */
function dashboardCards(Assert $page, string $role): array
{
    $section = collect($page->toArray()['props']['sections'])->firstWhere('role', $role);

    return collect($section['cards'] ?? [])->keyBy('key')->all();
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('a student sees their eligibility and current stage on the dashboard', function () {
    $this->seed(MenuSeeder::class);
    $student = studentAccount();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) {
            $page->where('eligibility.status', 'eligible')
                ->where('navigation', fn ($navigation) => ! collect($navigation)->flatMap(fn ($item) => [$item['tag'], ...array_column($item['children'], 'tag')])->contains('eligibility'));

            $stage = dashboardCards($page, 'mahasiswa')['stage'];

            expect($stage['value'])->toBe('no_title')
                ->and($stage['href'])->toBe('/mahasiswa/title');
        });
});

test('the sekprodi and kaprodi see what waits for them in their programs', function () {
    ['thesis' => $thesis] = supervisedThesis();
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::ProposalSeminar]);
    Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Submitted]);
    $pending = Thesis::factory()->create(['study_program_id' => $thesis->study_program_id]);
    TitleSubmission::factory()->create(['thesis_id' => $pending->id, 'status' => TitleSubmissionStatus::Submitted]);
    Registration::factory()->create(['status' => RegistrationStatus::Submitted]);

    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    $this->actingAs($sekprodi)
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) {
            $pending = dashboardCards($page, 'sekprodi')['registrationsPending'];

            expect($pending['value'])->toBe(1)
                ->and($pending['tone'])->toBe('attention')
                ->and(dashboardCards($page, 'kaprodi'))->toBe([])
                ->and($page->toArray()['props']['eligibility'])->toBeNull();
        });

    $this->actingAs(kaprodiFor($thesis->study_program_id))
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) {
            expect(dashboardCards($page, 'kaprodi')['titlesPending']['value'])->toBe(1)
                ->and(dashboardCards($page, 'sekprodi'))->toBe([]);
        });
});

test('a supervisor sees the drafts waiting for their review', function () {
    ['supervisor1' => $supervisor, 'student' => $student, 'conversation1' => $conversation] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation), [
        'stage' => 'proposal',
        'topic' => 'Bab 1',
        'file' => UploadedFile::fake()->create('bab-1.pdf', 100, 'application/pdf'),
    ]);

    $this->actingAs($supervisor)
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) {
            $cards = dashboardCards($page, 'dosen');

            expect($cards['supervisedStudents']['value'])->toBe(1)
                ->and($cards['draftsToReview']['value'])->toBe(1)
                ->and($cards['draftsToReview']['href'])->toBe('/dosen/approval-requests');
        });
});
