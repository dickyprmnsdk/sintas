<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Search and page-size filters shared by admin data tables.
 *
 * Invalid values fall back to defaults instead of failing validation,
 * because these come from the address bar of a GET request.
 */
class ListingRequest extends FormRequest
{
    /**
     * Page sizes offered in the "Show N entries" selector.
     *
     * @var list<int>
     */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /**
     * Access is enforced by the route's permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function search(): string
    {
        return mb_substr(trim($this->string('search')->toString()), 0, 100);
    }

    public function perPage(): int
    {
        $perPage = $this->integer('per_page', self::PER_PAGE_OPTIONS[0]);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::PER_PAGE_OPTIONS[0];
    }

    /**
     * @return array{search: string, per_page: int}
     */
    public function filters(): array
    {
        return [
            'search' => $this->search(),
            'per_page' => $this->perPage(),
        ];
    }
}
