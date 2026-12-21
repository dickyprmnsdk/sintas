<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLecturerRequest extends FormRequest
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
        foreach (['nip', 'nidn'] as $field) {
            $value = $this->input($field);

            $this->merge([$field => is_string($value) && trim($value) !== '' ? trim($value) : null]);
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
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'required_without:nidn', 'string', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('lecturers', 'nip')->ignore($this->route('lecturer'))],
            'nidn' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'max:20', Rule::unique('lecturers', 'nidn')->ignore($this->route('lecturer'))],
            'study_program_id' => ['nullable', 'integer', Rule::exists('study_programs', 'id')],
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
            'name' => __('validation.attributes.lecturer_name'),
            'nip' => 'NIP',
            'nidn' => 'NIDN',
            'study_program_id' => __('validation.attributes.home_study_program'),
        ];
    }
}
