<?php

namespace App\Http\Requests\Mahasiswa;

use App\Enums\Feature;
use App\Models\ActivityPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Files for a seminar/defense registration, keyed by document type.
 */
class StoreRegistrationRequest extends FormRequest
{
    /**
     * Registering needs the create permission of the period's kind.
     */
    public function authorize(): bool
    {
        return $this->user()->can($this->period()->type->studentFeature()->permission(Feature::Create));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $extensions = implode(',', (array) config('sintesa.uploads.attachment_extensions'));

        return [
            'files' => ['array'],
            'files.*' => ['file', "extensions:{$extensions}", 'max:'.(int) config('sintesa.uploads.max_kilobytes')],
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
            'files.*' => __('validation.attributes.registration_file'),
        ];
    }

    public function period(): ActivityPeriod
    {
        /** @var ActivityPeriod $period */
        $period = $this->route('activity_period');

        return $period;
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function documentFiles(): array
    {
        $files = [];

        foreach ((array) $this->file('files', []) as $documentTypeId => $file) {
            if ($file instanceof UploadedFile) {
                $files[(int) $documentTypeId] = $file;
            }
        }

        return $files;
    }
}
