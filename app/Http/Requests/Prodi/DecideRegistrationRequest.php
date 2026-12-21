<?php

namespace App\Http\Requests\Prodi;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Registration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideRegistrationRequest extends FormRequest
{
    /**
     * Only a Sekprodi of the registration's program (or an administrator)
     * verifies it; the route already requires `verify-registrations`.
     */
    public function authorize(): bool
    {
        return $this->user()->managesProgram(Role::Sekprodi, $this->registration()->activityPeriod->study_program_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(RegistrationStatus::class)->only(RegistrationStatus::decisions())],
            'notes' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') !== RegistrationStatus::Verified->value),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.required' => __('validation.custom.registration_notes_required'),
        ];
    }

    public function decision(): RegistrationStatus
    {
        return RegistrationStatus::from($this->validated('decision'));
    }

    public function registration(): Registration
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');

        return $registration;
    }
}
