<?php

namespace App\Http\Requests\Prodi;

use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\StudyProgram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequirementRuleRequest extends FormRequest
{
    /**
     * Only a Sekprodi assigned to this study program may change its rules.
     */
    public function authorize(): bool
    {
        /** @var StudyProgram $studyProgram */
        $studyProgram = $this->route('study_program');

        return $this->user()->actsForStudyProgram(Role::Sekprodi, $studyProgram);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        foreach (['min_gpa', 'min_credits', 'max_d_grades', 'max_e_grades'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(RequirementStage::class)],
            'min_gpa' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,4'],
            'min_credits' => ['nullable', 'integer', 'between:0,300'],
            'max_d_grades' => ['nullable', 'integer', 'between:0,50'],
            'max_e_grades' => ['nullable', 'integer', 'between:0,50'],
            'requires_financial_clearance' => ['required', 'boolean'],
            'requires_active_status' => ['required', 'boolean'],
            'max_data_age_days' => ['required', 'integer', 'between:1,365'],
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
            'stage' => __('validation.attributes.requirement_stage'),
            'min_gpa' => __('validation.attributes.min_gpa'),
            'min_credits' => __('validation.attributes.min_credits'),
            'max_d_grades' => __('validation.attributes.max_d_grades'),
            'max_e_grades' => __('validation.attributes.max_e_grades'),
            'max_data_age_days' => __('validation.attributes.max_data_age_days'),
        ];
    }
}
