<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\RequirementStage;
use App\Http\Controllers\Controller;
use App\Services\Eligibility\EligibilityChecker;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EligibilityController extends Controller
{
    /**
     * Show the signed-in student's requirement checklist for submitting a title.
     */
    public function show(Request $request, EligibilityChecker $checker): Response
    {
        $student = $request->user()->student?->load('studyProgram:id,name,level');

        return Inertia::render('mahasiswa/eligibility', [
            'student' => $student === null ? null : [
                'nim' => $student->nim,
                'name' => $student->name,
                'study_program' => $student->studyProgram->level->value.' '.$student->studyProgram->name,
            ],
            'eligibility' => $checker->checkUser($request->user(), RequirementStage::TitleSubmission)->toArray(),
        ]);
    }
}
