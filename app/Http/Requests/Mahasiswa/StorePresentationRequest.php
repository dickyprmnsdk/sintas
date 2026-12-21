<?php

namespace App\Http\Requests\Mahasiswa;

use App\Models\Registration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePresentationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadPresentation', $this->registration());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $extensions = implode(',', config('sintesa.uploads.presentation_extensions'));

        return [
            'file' => ['required', 'file', "extensions:{$extensions}", "mimes:{$extensions}", 'max:'.config('sintesa.uploads.max_kilobytes')],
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
            'file' => __('validation.attributes.presentation_file'),
        ];
    }

    public function registration(): Registration
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');

        return $registration;
    }
}
