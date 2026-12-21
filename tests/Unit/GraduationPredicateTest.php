<?php

use App\Enums\GraduationPredicate;

test('the predicate follows the D3 and S1 GPA ranges', function (?float $gpa, ?GraduationPredicate $expected) {
    expect(GraduationPredicate::for($gpa))->toBe($expected);
})->with([
    'below every range' => [2.75, null],
    'lowest satisfactory' => [2.76, GraduationPredicate::Satisfactory],
    'highest satisfactory' => [3.00, GraduationPredicate::Satisfactory],
    'lowest very satisfactory' => [3.01, GraduationPredicate::VerySatisfactory],
    'highest very satisfactory' => [3.50, GraduationPredicate::VerySatisfactory],
    'lowest cum laude' => [3.51, GraduationPredicate::CumLaude],
    'unknown GPA' => [null, null],
]);
