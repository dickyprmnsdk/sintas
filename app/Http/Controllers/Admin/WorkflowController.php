<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalType;
use App\Enums\Role as RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyWorkflowsRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreWorkflowRequest;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Langkah: approval flows, their steps, and their approvers.
 */
class WorkflowController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $workflows = Workflow::query()
            ->withCount(['steps', 'approvals'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Workflow $workflow): array => [
                'id' => $workflow->id,
                'name' => $workflow->name,
                'subject' => $workflow->subject,
                'is_active' => $workflow->is_active,
                'steps_count' => (int) $workflow->getAttribute('steps_count'),
                'approvals_count' => (int) $workflow->getAttribute('approvals_count'),
            ]);

        return Inertia::render('admin/workflows/index', [
            'workflows' => $workflows,
            'filters' => $request->filters(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/workflows/form', [
            'workflow' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreWorkflowRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit): void {
            $workflow = Workflow::query()->create($request->safe()->only(['name', 'subject', 'is_active']));

            $this->saveSteps($workflow, $request->steps());

            $audit->record('workflow.created', $workflow, $workflow->name, [
                'subject' => $workflow->subject,
                'steps' => array_column($request->steps(), 'name'),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.workflowCreated']);

        return to_route('admin.workflows.index');
    }

    public function edit(Workflow $workflow): Response
    {
        $workflow->load('steps.approvers:id');

        return Inertia::render('admin/workflows/form', [
            'workflow' => [
                'id' => $workflow->id,
                'name' => $workflow->name,
                'subject' => $workflow->subject,
                'is_active' => $workflow->is_active,
                'has_approvals' => $workflow->approvals()->exists(),
                'steps' => $workflow->steps->map(fn (WorkflowStep $step): array => [
                    'name' => $step->name,
                    'approval_type' => $step->approval_type->value,
                    'approvers' => $step->approvers->pluck('id')->values(),
                ])->values(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(StoreWorkflowRequest $request, Workflow $workflow, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $workflow, $audit): void {
            $workflow->fill($request->safe()->only(['name', 'subject', 'is_active']));
            $changes = $audit->changesOf($workflow);
            $workflow->save();

            if (! $workflow->approvals()->exists()) {
                $workflow->steps()->delete();
                $this->saveSteps($workflow, $request->steps());
                $changes['steps'] = array_column($request->steps(), 'name');
            }

            $audit->record('workflow.updated', $workflow, $workflow->name, $changes);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.workflowUpdated']);

        return to_route('admin.workflows.index');
    }

    public function destroy(Workflow $workflow, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDeletable([$workflow]);
        $this->delete($workflow, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.workflowDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyWorkflowsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $workflows = Workflow::query()->whereKey($request->ids())->get();

        $this->ensureDeletable($workflows->all());

        DB::transaction(fn () => $workflows->each(fn (Workflow $workflow) => $this->delete($workflow, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.workflowsDeleted']);

        return back();
    }

    /**
     * @param  list<array{name: string, approval_type: string, approvers: list<int>}>  $steps
     */
    private function saveSteps(Workflow $workflow, array $steps): void
    {
        foreach ($steps as $index => $step) {
            $workflow->steps()->create([
                'name' => $step['name'],
                'order' => $index + 1,
                'approval_type' => $step['approval_type'],
            ])->approvers()->sync($step['approvers']);
        }
    }

    /**
     * Workflows with approval history are kept; deactivate them instead.
     *
     * @param  array<int, Workflow>  $workflows
     */
    private function ensureDeletable(array $workflows): void
    {
        $used = array_filter($workflows, fn (Workflow $workflow): bool => $workflow->approvals()->exists());

        if ($used !== []) {
            throw ValidationException::withMessages([
                'ids' => __('validation.custom.workflows_in_use', [
                    'workflows' => implode(', ', array_map(fn (Workflow $workflow): string => $workflow->name, $used)),
                ]),
            ]);
        }
    }

    private function delete(Workflow $workflow, AuditLogger $audit): void
    {
        $audit->record('workflow.deleted', $workflow, $workflow->name, ['subject' => $workflow->subject]);

        $workflow->delete();
    }

    /**
     * @return array{subjects: list<string>, approvalTypes: list<string>, approvers: list<array{id: int, name: string, email: string}>}
     */
    private function formOptions(): array
    {
        return [
            'subjects' => array_keys(Workflow::subjects()),
            'approvalTypes' => array_column(ApprovalType::cases(), 'value'),
            'approvers' => array_values(User::query()
                ->whereDoesntHave('roles', fn ($query) => $query->where('name', RoleName::Mahasiswa->value))
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
                ->all()),
        ];
    }
}
