<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTitleSubmissionRequest extends FormRequest
{
    /**
     * Only students who are eligible right now may submit, even when the
     * request is sent directly without the page.
     */
    public function authorize(): bool
    {
        return $this->user()->can('submit-title');
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $titles = $this->input('titles');

        if (! is_array($titles)) {
            return;
        }

        $this->merge([
            'titles' => array_map(fn (mixed $option): mixed => is_array($option) ? [
                'title' => is_string($option['title'] ?? null) ? preg_replace('/\s+/', ' ', trim($option['title'])) : ($option['title'] ?? null),
                'summary' => is_string($option['summary'] ?? null) ? trim($option['summary']) : ($option['summary'] ?? null),
            ] : $option, $titles),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only the first title is mandatory. The other options may be left blank,
     * but a title and its summary always come together.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titles' => ['required', 'array', 'list', 'max:'.self::optionCount()],
            'titles.*' => ['required', 'array:title,summary'],
            'titles.0.title' => ['required'],
            'titles.0.summary' => ['required'],
            'titles.*.title' => ['nullable', 'required_with:titles.*.summary', 'string', 'min:10', 'max:255', 'distinct:ignore_case'],
            'titles.*.summary' => ['nullable', 'required_with:titles.*.title', 'string', 'min:50', 'max:5000'],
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
            'titles.max' => __('validation.custom.title_options_max', ['count' => self::optionCount()]),
            'titles.*.title.distinct' => __('validation.custom.title_options_distinct'),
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
            'titles' => __('validation.attributes.thesis_titles'),
            'titles.*.title' => __('validation.attributes.thesis_title'),
            'titles.*.summary' => __('validation.attributes.thesis_summary'),
        ];
    }

    /**
     * The proposed titles in the order the student ranked them, without the
     * options that were left blank.
     *
     * @return list<array{title: string, summary: string}>
     */
    public function titleOptions(): array
    {
        /** @var list<array{title: string, summary: string}> $titles */
        $titles = $this->validated('titles');

        return array_values(array_filter($titles, fn (array $option): bool => filled($option['title'] ?? null)));
    }

    /**
     * How many alternative titles a submission may contain.
     */
    public static function optionCount(): int
    {
        return (int) config('sintesa.title_submission.options');
    }
}
