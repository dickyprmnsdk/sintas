<?php

namespace App\Http\Requests\Admin;

use App\Models\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A permission for a menu feature: its checkbox title, its name (e.g.
 * `r-rooms`), and the feature key of the menu it belongs to.
 */
class StorePermissionRequest extends FormRequest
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
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'name' => is_string($this->input('name')) ? Str::lower(trim($this->input('name'))) : $this->input('name'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Permission|null $permission */
        $permission = $this->route('permission');

        return [
            'title' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:125', 'regex:/^[a-z]+-[a-z0-9-]+$/', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($permission?->id)],
            'feature' => ['required', 'string', Rule::exists('menus', 'permission')],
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
            'name.regex' => __('validation.custom.permission_name_format'),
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
            'title' => __('validation.attributes.permission_title'),
            'name' => __('validation.attributes.permission_name'),
            'feature' => __('validation.attributes.permission_feature'),
        ];
    }
}
