<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Save a role's permissions, and for a role an administrator added also its
 * name and description. Built-in roles keep their translated names; their
 * machine names never change, so existing accounts are unaffected.
 */
class UpdateRoleRequest extends StoreRoleRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $permissionRules = [
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ];

        if ($this->role()->isSystem()) {
            return $permissionRules;
        }

        return [
            'label' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            ...$permissionRules,
        ];
    }

    /**
     * Added roles need a unique name.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return $this->role()->isSystem() ? [] : parent::after();
    }

    public function role(): Role
    {
        /** @var Role $role */
        $role = $this->route('role');

        return $role;
    }
}
