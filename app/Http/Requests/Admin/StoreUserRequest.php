<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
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
        $this->merge([
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
            'username' => is_string($this->input('username')) && trim($this->input('username')) !== '' ? Str::lower(trim($this->input('username'))) : null,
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'username' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($this->route('user'))],
            'password' => [$this->passwordIsRequired() ? 'required' : 'nullable', 'string', Password::defaults()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'kaprodi_program_ids' => ['array'],
            'kaprodi_program_ids.*' => ['integer', 'distinct', Rule::exists('study_programs', 'id')],
            'sekprodi_program_ids' => ['array'],
            'sekprodi_program_ids.*' => ['integer', 'distinct', Rule::exists('study_programs', 'id')],
        ];
    }

    /**
     * Require a study program for every program-scoped role.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('roles') || $validator->errors()->has('roles.*')) {
                    return;
                }

                foreach ([Role::Kaprodi, Role::Sekprodi] as $role) {
                    if ($this->hasRole($role) && $this->programIdsFor($role) === []) {
                        $validator->errors()->add(
                            "{$role->value}_program_ids",
                            __('validation.custom.program_scope_required', ['role' => $role->label()]),
                        );
                    }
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
            'password' => __('validation.attributes.initial_password'),
        ];
    }

    public function hasRole(Role $role): bool
    {
        return in_array($role->value, (array) $this->input('roles', []), true);
    }

    /**
     * Study program IDs submitted for a scoped role, ignored when the role is not selected.
     *
     * @return list<int>
     */
    public function programIdsFor(Role $role): array
    {
        if (! $this->hasRole($role)) {
            return [];
        }

        return array_values(array_map('intval', (array) $this->input("{$role->value}_program_ids", [])));
    }

    protected function passwordIsRequired(): bool
    {
        return true;
    }
}
