<?php

use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\RequirementRuleVersion;
use App\Models\StudyProgram;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function sekprodiFor(StudyProgram $studyProgram): User
{
    $sekprodi = userWithRole(Role::Dosen, Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $studyProgram->id, 'role' => Role::Sekprodi]);

    return $sekprodi;
}

/**
 * @return array<string, mixed>
 */
function validRulePayload(array $overrides = []): array
{
    return [
        'stage' => 'title_submission',
        'min_gpa' => '2.75',
        'min_credits' => '120',
        'requires_financial_clearance' => true,
        'requires_active_status' => true,
        'max_data_age_days' => '7',
        ...$overrides,
    ];
}

test('a sekprodi sees only the study programs assigned to them', function () {
    $assigned = StudyProgram::factory()->create(['name' => 'Manajemen']);
    StudyProgram::factory()->create(['name' => 'Akuntansi']);

    $this->actingAs(sekprodiFor($assigned))
        ->get(route('prodi.requirement-rules.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('prodi/requirement-rules/index')
            ->has('studyPrograms', 1)
            ->where('studyPrograms.0.id', $assigned->id)
            ->where('studyPrograms.0.rules.title_submission', null)
            ->where('studyPrograms.0.rules.final_defense', null));
});

test('saving a rule creates a new version and keeps the previous one', function () {
    $studyProgram = StudyProgram::factory()->create();
    RequirementRuleVersion::factory()->create(['study_program_id' => $studyProgram->id, 'min_gpa' => 2.50]);
    $sekprodi = sekprodiFor($studyProgram);

    $this->actingAs($sekprodi)
        ->from(route('prodi.requirement-rules.index'))
        ->post(route('prodi.requirement-rules.store', $studyProgram), validRulePayload(['min_gpa' => '3.00', 'min_credits' => '']))
        ->assertRedirect(route('prodi.requirement-rules.index'));

    $versions = RequirementRuleVersion::where('study_program_id', $studyProgram->id)->orderBy('version')->get();

    expect($versions)->toHaveCount(2)
        ->and($versions[0]->min_gpa)->toBe('2.50')
        ->and($versions[1]->version)->toBe(2)
        ->and($versions[1]->min_gpa)->toBe('3.00')
        ->and($versions[1]->min_credits)->toBeNull()
        ->and($versions[1]->created_by)->toBe($sekprodi->id)
        ->and(RequirementRuleVersion::current($studyProgram->id, RequirementStage::TitleSubmission)->is($versions[1]))->toBeTrue();
});

test('the final defense rule is versioned apart from the title rule', function () {
    $studyProgram = StudyProgram::factory()->create();
    RequirementRuleVersion::factory()->create(['study_program_id' => $studyProgram->id]);
    $sekprodi = sekprodiFor($studyProgram);

    $this->actingAs($sekprodi)
        ->post(route('prodi.requirement-rules.store', $studyProgram), validRulePayload(['stage' => 'final_defense', 'min_gpa' => '3.00', 'min_credits' => '144']))
        ->assertSessionHasNoErrors();

    $finalDefense = RequirementRuleVersion::current($studyProgram->id, RequirementStage::FinalDefense);

    expect($finalDefense->version)->toBe(1)
        ->and($finalDefense->min_credits)->toBe(144)
        ->and(RequirementRuleVersion::current($studyProgram->id, RequirementStage::TitleSubmission)->min_gpa)->toBe('2.75');

    $this->actingAs($sekprodi)
        ->get(route('prodi.requirement-rules.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('studyPrograms.0.rules.final_defense.min_gpa', '3.00')
            ->where('studyPrograms.0.graduation_credits', $studyProgram->level->graduationCredits()));
});

test('a sekprodi cannot change the rules of another study program', function () {
    $other = StudyProgram::factory()->create();

    $this->actingAs(sekprodiFor(StudyProgram::factory()->create()))
        ->post(route('prodi.requirement-rules.store', $other), validRulePayload())
        ->assertForbidden();

    $this->assertDatabaseCount('requirement_rule_versions', 0);
});

test('roles without the requirement permission cannot manage rules', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('prodi.requirement-rules.index'))
        ->assertForbidden();
});

test('rule values must be within valid ranges', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(sekprodiFor($studyProgram))
        ->post(route('prodi.requirement-rules.store', $studyProgram), validRulePayload([
            'min_gpa' => '4.5',
            'min_credits' => '-1',
            'max_data_age_days' => '0',
        ]))
        ->assertSessionHasErrors(['min_gpa', 'min_credits', 'max_data_age_days']);

    $this->actingAs(sekprodiFor($studyProgram))
        ->post(route('prodi.requirement-rules.store', $studyProgram), validRulePayload(['stage' => 'wisuda', 'max_d_grades' => '-1']))
        ->assertSessionHasErrors(['stage', 'max_d_grades']);

    $this->assertDatabaseCount('requirement_rule_versions', 0);
});

test('the yudisium rule stores the D and E grade limits', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(sekprodiFor($studyProgram))
        ->post(route('prodi.requirement-rules.store', $studyProgram), validRulePayload(['stage' => 'yudisium', 'max_d_grades' => '1', 'max_e_grades' => '0']))
        ->assertSessionHasNoErrors();

    expect(RequirementRuleVersion::current($studyProgram->id, RequirementStage::Yudisium))
        ->max_d_grades->toBe(1)
        ->max_e_grades->toBe(0);
});
