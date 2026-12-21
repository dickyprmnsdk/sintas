<?php

use App\Enums\Role;
use App\Models\StudyProgram;

test('a kaprodi acts only for the study programs assigned to them', function () {
    $assigned = StudyProgram::factory()->create();
    $other = StudyProgram::factory()->create();

    $kaprodi = userWithRole(Role::Dosen, Role::Kaprodi);
    $kaprodi->programScopes()->create(['study_program_id' => $assigned->id, 'role' => Role::Kaprodi]);

    expect($kaprodi->actsForStudyProgram(Role::Kaprodi, $assigned))->toBeTrue()
        ->and($kaprodi->actsForStudyProgram(Role::Kaprodi, $other))->toBeFalse()
        ->and($kaprodi->actsForStudyProgram(Role::Sekprodi, $assigned))->toBeFalse();
});

test('a leftover scope does not grant access once the role is removed', function () {
    $studyProgram = StudyProgram::factory()->create();

    $user = userWithRole(Role::Dosen, Role::Kaprodi);
    $user->programScopes()->create(['study_program_id' => $studyProgram->id, 'role' => Role::Kaprodi]);
    $user->removeRole(Role::Kaprodi->value);

    expect($user->actsForStudyProgram(Role::Kaprodi, $studyProgram))->toBeFalse();
});
