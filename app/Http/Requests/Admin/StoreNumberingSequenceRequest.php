<?php

namespace App\Http\Requests\Admin;

use App\Enums\SequenceReset;
use App\Models\NumberingSequence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreNumberingSequenceRequest extends FormRequest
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
            'module' => is_string($this->input('module')) ? Str::slug($this->input('module'), '_') : $this->input('module'),
            'prefix' => is_string($this->input('prefix')) ? trim($this->input('prefix')) : $this->input('prefix'),
            'format' => is_string($this->input('format')) ? trim($this->input('format')) : $this->input('format'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sequence = $this->route('sequence');

        return [
            'module' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::unique('numbering_sequences', 'module')->ignore($sequence instanceof NumberingSequence ? $sequence->id : null)],
            'prefix' => ['required', 'string', 'max:50'],
            'format' => ['required', 'string', 'max:150', 'regex:/\{seq\}/'],
            'next_number' => ['required', 'integer', 'min:1', 'max:99999999'],
            'increment' => ['required', 'integer', 'min:1', 'max:1000'],
            'padding' => ['required', 'integer', 'min:1', 'max:10'],
            'reset_type' => ['required', Rule::enum(SequenceReset::class)],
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
            'format.regex' => __('validation.custom.sequence_format_needs_seq'),
            'module.regex' => __('validation.custom.sequence_module_format'),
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
            'module' => __('validation.attributes.sequence_module'),
            'prefix' => __('validation.attributes.sequence_prefix'),
            'format' => __('validation.attributes.sequence_format'),
            'next_number' => __('validation.attributes.sequence_next_number'),
            'increment' => __('validation.attributes.sequence_increment'),
            'padding' => __('validation.attributes.sequence_padding'),
            'reset_type' => __('validation.attributes.sequence_reset_type'),
        ];
    }
}
