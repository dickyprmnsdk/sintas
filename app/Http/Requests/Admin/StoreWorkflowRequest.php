<?php

namespace App\Http\Requests\Admin;

use App\Enums\ApprovalType;
use App\Models\Workflow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A workflow with its ordered steps; each step lists who may approve it.
 */
class StoreWorkflowRequest extends FormRequest
{
    /**
     * Access is enforced by the route's permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', Rule::in(array_keys(Workflow::subjects()))],
            'is_active' => ['boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.name' => ['required', 'string', 'max:150'],
            'steps.*.approval_type' => ['required', Rule::enum(ApprovalType::class)],
            'steps.*.approvers' => ['required', 'array', 'min:1'],
            'steps.*.approvers.*' => ['integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * Steps of a workflow that already has approvals cannot change, so their
     * history stays intact.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $workflow = $this->route('workflow');

                if ($workflow instanceof Workflow && $workflow->approvals()->exists() && $this->stepsChanged($workflow)) {
                    $validator->errors()->add('steps', __('validation.custom.workflow_in_use'));
                }
            },
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('validation.attributes.workflow_name'),
            'subject' => __('validation.attributes.workflow_subject'),
            'steps' => __('validation.attributes.workflow_steps'),
            'steps.*.name' => __('validation.attributes.workflow_step_name'),
            'steps.*.approval_type' => __('validation.attributes.workflow_approval_type'),
            'steps.*.approvers' => __('validation.attributes.workflow_approvers'),
        ];
    }

    /**
     * @return list<array{name: string, approval_type: string, approvers: list<int>}>
     */
    public function steps(): array
    {
        /** @var list<array{name: string, approval_type: string, approvers: list<int|string>}> $steps */
        $steps = array_values($this->validated('steps'));

        return array_map(fn (array $step): array => [
            'name' => $step['name'],
            'approval_type' => $step['approval_type'],
            'approvers' => array_values(array_unique(array_map('intval', $step['approvers']))),
        ], $steps);
    }

    private function stepsChanged(Workflow $workflow): bool
    {
        $current = $workflow->steps()->with('approvers:id')->get()->map(fn ($step): array => [
            'name' => $step->name,
            'approval_type' => $step->approval_type->value,
            'approvers' => $step->approvers->pluck('id')->sort()->values()->all(),
        ])->all();

        $submitted = array_map(fn (mixed $step): array => [
            'name' => is_array($step) ? (string) ($step['name'] ?? '') : '',
            'approval_type' => is_array($step) ? (string) ($step['approval_type'] ?? '') : '',
            'approvers' => is_array($step) ? collect((array) ($step['approvers'] ?? []))->map(fn ($id): int => (int) $id)->sort()->values()->all() : [],
        ], array_values((array) $this->input('steps', [])));

        return $current !== $submitted;
    }
}
