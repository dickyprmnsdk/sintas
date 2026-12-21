<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Validation\Validator;

/**
 * Same rules as creating, except the password is optional (filled only to reset it)
 * and administrators cannot remove their own administrator role.
 */
class UpdateUserRequest extends StoreUserRequest
{
    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                /** @var User $editedUser */
                $editedUser = $this->route('user');

                if ($editedUser->is($this->user()) && ! $this->hasRole(Role::Admin)) {
                    $validator->errors()->add('roles', __('validation.custom.cannot_remove_own_admin'));
                }
            },
        ];
    }

    protected function passwordIsRequired(): bool
    {
        return false;
    }
}
