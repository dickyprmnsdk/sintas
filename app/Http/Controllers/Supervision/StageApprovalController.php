<?php

namespace App\Http\Controllers\Supervision;

use App\Enums\ApprovalStage;
use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\StoreStageApprovalRequest;
use App\Models\Conversation;
use App\Models\StageApproval;
use App\Models\SupervisorAssignment;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Supervision\ConversationManager;
use App\Services\Supervision\StageApprovalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StageApprovalController extends Controller
{
    /**
     * Give a formal stage approval ("ACC") for one draft version. A previous
     * approval of the same stage by this supervisor is revoked, so each
     * supervisor counts once.
     */
    public function store(StoreStageApprovalRequest $request, Conversation $conversation, ConversationManager $conversations, AuditLogger $audit): RedirectResponse
    {
        $stage = ApprovalStage::from($request->validated('stage'));

        DB::transaction(function () use ($request, $conversation, $conversations, $stage, $audit): void {
            SupervisorAssignment::query()->whereKey($conversation->supervisor_assignment_id)->lockForUpdate()->first();

            $now = CarbonImmutable::now();

            $revokedIds = StageApproval::query()
                ->active()
                ->where('supervisor_assignment_id', $conversation->supervisor_assignment_id)
                ->where('stage', $stage)
                ->pluck('id')
                ->all();

            StageApproval::query()->whereKey($revokedIds)->update(['revoked_at' => $now]);

            $approval = StageApproval::create([
                'thesis_id' => $conversation->thesis_id,
                'supervisor_assignment_id' => $conversation->supervisor_assignment_id,
                'stage' => $stage,
                'document_version_id' => $request->validated('document_version_id'),
                'notes' => $request->validated('notes'),
                'approved_at' => $now,
            ]);

            $conversations->post($conversation, $request->user(), [
                'type' => MessageType::Approval,
                'body' => $request->validated('notes'),
                'document_version_id' => $approval->document_version_id,
                'stage_approval_id' => $approval->id,
            ]);

            $student = $conversation->thesis->student;

            $audit->record('stage.approved', $approval, "{$student->nim} · {$student->name}", [
                'stage' => $stage->value,
                'document_version_id' => $approval->document_version_id,
                'position' => $conversation->supervisorAssignment->position,
                'revoked_approval_ids' => $revokedIds,
            ]);

            if ($stage === ApprovalStage::Revision && app(StageApprovalStatus::class)->isComplete($conversation->thesis, $stage)) {
                $student->user?->notify(new ActivityNotification('revisionCompleted', [], route('mahasiswa.yudisium.show', absolute: false)));
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.stageApproved']);

        return back();
    }
}
