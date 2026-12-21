<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Services\Supervision\StageApprovalStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Revisi: what the final defense asked to revise, and whether both
 * supervisors approved the revision (K03). Revision drafts and the approval
 * itself happen in the supervision chat.
 */
class RevisionController extends Controller
{
    public function show(Request $request, StageApprovalStatus $approvals): Response
    {
        $thesis = $request->user()->student?->activeThesis;
        $result = $thesis?->latestFinalDefenseResult();
        $revision = $thesis?->revisionResult();

        return Inertia::render('mahasiswa/revision', [
            'result' => $result === null ? null : [
                'outcome' => $result->outcome->value,
                'final_score' => $result->final_score === null ? null : (float) $result->final_score,
                'notes' => $result->notes,
                'finalized_at' => $result->finalized_at->toIso8601String(),
            ],
            'approval' => $thesis === null || $revision === null ? null : $approvals->summary($thesis, ApprovalStage::Revision),
            'isComplete' => $thesis?->hasCompletedFinalDefense() ?? false,
        ]);
    }
}
