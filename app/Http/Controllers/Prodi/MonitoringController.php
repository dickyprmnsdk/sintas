<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Feature;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Services\Supervision\StageApprovalStatus;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monitoring Progres for Kaprodi and Sekprodi: per supervised student, when
 * each supervision chat was last active, how many newest drafts wait for a
 * review, and the formal approvals. Chat contents are never included (K14).
 */
class MonitoringController extends Controller
{
    public function index(ListingRequest $request, StageApprovalStatus $approvalStatus): Response
    {
        $search = $request->search();
        $user = $request->user();
        $programIds = $user->hasRole(Role::Admin->value)
            ? null
            : $user->programScopes()->pluck('study_program_id')->all();

        $now = CarbonImmutable::now();
        $titleChangeProgramIds = $user->can(Feature::TitleApprovals->permission('decide')) ? $user->managedProgramIds(Role::Kaprodi) : [];

        $theses = Thesis::query()
            ->active()
            ->whereNotNull('title_approved_at')
            ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%"))))
            ->with(['student:id,nim,name', 'studyProgram:id,name,level', 'activeSupervisorAssignments.lecturer:id,name'])
            ->orderBy('title_approved_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Thesis $thesis): array => [
                'id' => $thesis->id,
                'student' => [
                    'name' => $thesis->student->name,
                    'nim' => $thesis->student->nim,
                    'study_program' => $thesis->studyProgram->level->value.' '.$thesis->studyProgram->name,
                ],
                'title' => $thesis->title,
                'period' => [
                    'status' => $thesis->supervisionPeriodStatus($now)?->value,
                    'deadline' => $thesis->supervisionDeadline()?->toIso8601String(),
                    'extension_deadline' => $thesis->extensionDeadline()?->toIso8601String(),
                ],
                'can_change_title' => $titleChangeProgramIds === null || in_array($thesis->study_program_id, $titleChangeProgramIds, true),
                'supervisors' => $thesis->activeSupervisorAssignments
                    ->sortBy('position')
                    ->map(fn (SupervisorAssignment $assignment): array => [
                        'position' => $assignment->position,
                        'name' => $assignment->lecturer->name,
                        'last_activity_at' => Conversation::query()
                            ->where('supervisor_assignment_id', $assignment->id)
                            ->first()
                            ?->last_message_at
                            ?->toIso8601String(),
                        'pending_reviews' => DocumentVersion::query()
                            ->whereHas('document', fn ($query) => $query->where('thesis_id', $thesis->id))
                            ->latestOfItsDocument()
                            ->unreviewedBy([$assignment->id])
                            ->count(),
                    ])
                    ->values(),
                'approvals' => array_map(fn (ApprovalStage $stage): array => [
                    'stage' => $stage->value,
                    'approved' => count(array_filter(array_column($approvalStatus->summary($thesis, $stage)['positions'], 'approved'))),
                    'complete' => $approvalStatus->isComplete($thesis, $stage),
                ], ApprovalStage::supervisableFor($thesis)),
            ]);

        return Inertia::render('prodi/monitoring/index', [
            'theses' => $theses,
            'filters' => $request->filters(),
        ]);
    }
}
