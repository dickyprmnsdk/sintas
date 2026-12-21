<?php

namespace App\Http\Requests\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Models\StudyProgram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A seminar/defense registration window in a program the Sekprodi manages.
 */
class StoreActivityPeriodRequest extends FormRequest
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
            'quota' => $this->filled('quota') ? $this->input('quota') : null,
            'document_type_ids' => array_values(array_filter((array) $this->input('document_type_ids', []))),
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
            'study_program_id' => ['required', 'integer', Rule::exists('study_programs', 'id')],
            'type' => ['required', Rule::enum(ApprovalStage::class)->only([...ApprovalStage::activities(), ApprovalStage::Yudisium])],
            'name' => ['required', 'string', 'max:150'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document_type_ids' => ['array'],
            'document_type_ids.*' => ['integer', 'distinct', Rule::exists('document_types', 'id')->where('is_active', true)],
        ];
    }

    /**
     * The program must be one the user manages, and D3 has no proposal
     * seminar (K10).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['study_program_id', 'type'])) {
                    return;
                }

                $studyProgramId = (int) $this->input('study_program_id');

                if (! $this->user()->managesProgram(Role::Sekprodi, $studyProgramId)) {
                    $validator->errors()->add('study_program_id', __('validation.custom.program_not_managed'));

                    return;
                }

                $level = StudyProgram::query()->findOrFail($studyProgramId)->level;

                if (! in_array(ApprovalStage::from((string) $this->input('type')), ApprovalStage::periodTypesFor($level), true)) {
                    $validator->errors()->add('type', __('validation.custom.stage_not_for_level'));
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
            'study_program_id' => __('validation.attributes.study_program'),
            'type' => __('validation.attributes.activity_type'),
            'name' => __('validation.attributes.period_name'),
            'opens_at' => __('validation.attributes.opens_at'),
            'closes_at' => __('validation.attributes.closes_at'),
            'quota' => __('validation.attributes.quota'),
            'document_type_ids' => __('validation.attributes.required_documents'),
        ];
    }

    /**
     * @return list<int>
     */
    public function documentTypeIds(): array
    {
        return array_values(array_map('intval', $this->validated('document_type_ids', [])));
    }

    /**
     * @return array<string, mixed>
     */
    public function periodData(): array
    {
        return $this->safe()->except(['document_type_ids']);
    }
}
