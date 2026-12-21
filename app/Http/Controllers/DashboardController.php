<?php

namespace App\Http\Controllers;

use App\Enums\Feature;
use App\Enums\RequirementStage;
use App\Services\Dashboard\DashboardSummary;
use App\Services\Eligibility\EligibilityChecker;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda: quick actions (built on the frontend from the user's menu), the
 * cards that need attention for each of the user's roles, and for students
 * their title-submission eligibility.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardSummary $summary, EligibilityChecker $checker): Response
    {
        $user = $request->user();
        $showsEligibility = $user->student !== null && $user->can(Feature::Eligibilities->permission());

        return Inertia::render('dashboard', [
            'sections' => $summary->sectionsFor($user),
            'eligibility' => $showsEligibility ? $checker->checkUser($user, RequirementStage::TitleSubmission)->toArray() : null,
        ]);
    }
}
