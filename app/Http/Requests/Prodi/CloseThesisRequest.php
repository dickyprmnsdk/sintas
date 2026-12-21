<?php

namespace App\Http\Requests\Prodi;

use App\Enums\Role;
use App\Models\Thesis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloseThesisRequest extends FormRequest
{
    /**
     * Only a Kaprodi of the thesis's program asks for a new title; the route
     * already requires `decide-title-approvals`.
     */
    public function authorize(): bool
    {
        /** @var Thesis $thesis */
        $thesis = $this->route('thesis');

        return $this->user()->managesProgram(Role::Kaprodi, $thesis->study_program_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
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
            'reason' => __('validation.attributes.title_change_reason'),
        ];
    }
}
