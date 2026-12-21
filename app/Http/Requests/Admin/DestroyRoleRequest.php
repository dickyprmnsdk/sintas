<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Delete a role an administrator added. Built-in roles cannot be deleted, and
 * a role still held by accounts must be removed from them first so nobody
 * loses access by surprise.
 */
class DestroyRoleRequest extends FormRequest
{
    /**
     * Built-in roles cannot be deleted.
     */
    public function authorize(): bool
    {
        return ! $this->role()->isSystem();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $accounts = $this->role()->users()->count();

                if ($accounts > 0) {
                    $validator->errors()->add('role', __('validation.custom.role_in_use', ['count' => $accounts]));
                }
            },
        ];
    }

    public function role(): Role
    {
        /** @var Role $role */
        $role = $this->route('role');

        return $role;
    }
}
