<?php

namespace App\Http\Requests\Prodi;

use App\Enums\TitleSubmissionStatus;
use App\Models\TitleSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideTitleSubmissionRequest extends FormRequest
{
    /**
     * Only a Kaprodi of the thesis's program may decide a pending title.
     */
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->submission());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(TitleSubmissionStatus::class)->only(TitleSubmissionStatus::decisions())],
            'option_id' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') === TitleSubmissionStatus::Approved->value),
                'nullable',
                'integer',
                Rule::exists('title_submission_options', 'id')->where('title_submission_id', $this->submission()->id),
            ],
            'notes' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') !== TitleSubmissionStatus::Approved->value),
                'nullable',
                'string',
                'max:2000',
            ],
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
            'notes.required' => __('validation.custom.decision_notes_required'),
            'option_id.required' => __('validation.custom.title_option_required'),
            'option_id.exists' => __('validation.custom.title_option_required'),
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
            'decision' => __('validation.attributes.title_decision'),
            'notes' => __('validation.attributes.decision_notes'),
            'option_id' => __('validation.attributes.chosen_title'),
        ];
    }

    public function decision(): TitleSubmissionStatus
    {
        return TitleSubmissionStatus::from($this->validated('decision'));
    }

    /**
     * The option to approve, only when the decision is an approval.
     */
    public function chosenOptionId(): ?int
    {
        return $this->decision() === TitleSubmissionStatus::Approved ? (int) $this->validated('option_id') : null;
    }

    public function submission(): TitleSubmission
    {
        /** @var TitleSubmission $titleSubmission */
        $titleSubmission = $this->route('title_submission');

        return $titleSubmission;
    }
}
