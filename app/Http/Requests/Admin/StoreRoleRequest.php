<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A role added by an administrator: a display name, a description, and the
 * permissions it grants.
 */
class StoreRoleRequest extends FormRequest
{
    /**
     * Access is enforced by the route's "can:users.manage" middleware.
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
            'label' => is_string($this->input('label')) ? preg_replace('/\s+/', ' ', trim($this->input('label'))) : $this->input('label'),
            'description' => is_string($this->input('description')) && trim($this->input('description')) !== '' ? trim($this->input('description')) : null,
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
            'label' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ];
    }

    /**
     * The generated role name must not collide with another role.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('label')) {
                    return;
                }

                $name = $this->roleName();

                if ($name === '') {
                    $validator->errors()->add('label', __('validation.custom.role_label_invalid'));

                    return;
                }

                $editedRole = $this->route('role');
                $editedRoleId = $editedRole instanceof Role ? $editedRole->id : null;

                $isTaken = Role::query()
                    ->where('guard_name', 'web')
                    ->where(fn ($query) => $query->where('name', $name)->orWhere('label', $this->input('label')))
                    ->when($editedRoleId !== null, fn ($query) => $query->whereKeyNot($editedRoleId))
                    ->exists();

                if ($isTaken) {
                    $validator->errors()->add('label', __('validation.custom.role_label_taken'));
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
            'label' => __('validation.attributes.role_label'),
            'description' => __('validation.attributes.description'),
        ];
    }

    /**
     * The machine name derived from the display name, e.g. "Staf TU" → "staf_tu".
     */
    public function roleName(): string
    {
        return Str::slug((string) $this->input('label'), '_');
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        return array_values($this->validated('permissions', []));
    }
}
