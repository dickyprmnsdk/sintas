<?php

namespace App\Http\Requests\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A new rubric version: its components and weights (summing to 100) and
 * the score needed to pass. A general rubric (no study program) is for
 * administrators; a Sekprodi writes rubrics for their own programs.
 */
class StoreRubricRequest extends FormRequest
{
    /**
     * Access is enforced by the route's permission middleware; the program
     * scope is checked in after().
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
        $this->merge([
            'study_program_id' => $this->filled('study_program_id') ? $this->input('study_program_id') : null,
            'components' => array_values((array) $this->input('components', [])),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ApprovalStage::class)->only(ApprovalStage::activities())],
            'study_program_id' => ['nullable', 'integer', Rule::exists('study_programs', 'id')],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'components' => ['required', 'array', 'min:1', 'max:20'],
            'components.*.name' => ['required', 'string', 'max:150'],
            'components.*.weight' => ['required', 'numeric', 'gt:0', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $programId = $this->input('study_program_id');

                if ($programId === null && $this->user()->managedProgramIds(Role::Sekprodi) !== null) {
                    $validator->errors()->add('study_program_id', __('validation.custom.rubric_general_admin_only'));
                } elseif ($programId !== null && ! $this->user()->managesProgram(Role::Sekprodi, (int) $programId)) {
                    $validator->errors()->add('study_program_id', __('validation.custom.program_not_managed'));
                }

                $total = array_sum(array_map(fn (array $component): float => (float) $component['weight'], $this->components()));

                if (abs($total - 100) > 0.001) {
                    $validator->errors()->add('components', __('validation.custom.rubric_weights_total', ['total' => round($total, 2)]));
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
            'type' => __('validation.attributes.activity_type'),
            'study_program_id' => __('validation.attributes.study_program'),
            'passing_score' => __('validation.attributes.passing_score'),
            'components.*.name' => __('validation.attributes.component_name'),
            'components.*.weight' => __('validation.attributes.component_weight'),
        ];
    }

    /**
     * @return list<array{name: string, weight: float|string}>
     */
    public function components(): array
    {
        /** @var list<array{name: string, weight: float|string}> $components */
        $components = array_values((array) $this->input('components', []));

        return $components;
    }
}
