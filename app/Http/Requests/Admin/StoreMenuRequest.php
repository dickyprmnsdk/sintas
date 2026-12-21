<?php

namespace App\Http\Requests\Admin;

use App\Models\Menu;
use App\Support\MenuIcons;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMenuRequest extends FormRequest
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
            'url' => is_string($this->input('url')) && trim($this->input('url')) !== '' ? trim($this->input('url')) : null,
            'tag' => is_string($this->input('tag')) ? Str::slug($this->input('tag')) : $this->input('tag'),
            'permission' => is_string($this->input('permission')) ? Str::lower(trim($this->input('permission'))) : $this->input('permission'),
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
            'is_enabled' => $this->boolean('is_enabled'),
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
            'title' => ['required', 'string', 'max:100'],
            'title_en' => ['required', 'string', 'max:100'],
            'url' => ['nullable', 'string', 'max:150'],
            'tag' => ['required', 'string', 'max:100', Rule::unique('menus', 'tag')->ignore($this->menu()?->id)],
            'icon' => ['nullable', 'string', Rule::in(MenuIcons::NAMES)],
            'permission' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/'],
            'parent_id' => ['nullable', 'integer', Rule::exists('menus', 'id')->whereNull('parent_id')],
            'is_enabled' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * The URL must be an existing route name, and a menu cannot become a
     * child of itself or move under another menu while it has children.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $url = $this->input('url');

                if (is_string($url) && ! Route::has($url)) {
                    $validator->errors()->add('url', __('validation.custom.menu_route_unknown'));
                }

                $menu = $this->menu();
                $parentId = $this->input('parent_id');

                if ($menu !== null && $parentId !== null && ((int) $parentId === $menu->id || $menu->children()->exists())) {
                    $validator->errors()->add('parent_id', __('validation.custom.menu_parent_invalid'));
                }
            },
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
            'permission.regex' => __('validation.custom.menu_permission_format'),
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
            'title' => __('validation.attributes.menu_title'),
            'title_en' => __('validation.attributes.menu_title_en'),
            'url' => __('validation.attributes.menu_url'),
            'tag' => __('validation.attributes.menu_tag'),
            'icon' => __('validation.attributes.menu_icon'),
            'permission' => __('validation.attributes.menu_permission'),
            'parent_id' => __('validation.attributes.menu_parent'),
            'sort_order' => __('validation.attributes.menu_sort_order'),
        ];
    }

    public function menu(): ?Menu
    {
        $menu = $this->route('menu');

        return $menu instanceof Menu ? $menu : null;
    }
}
