<?php

namespace App\Http\Requests\Supervision;

use App\Enums\DocumentStage;
use App\Models\Conversation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadDraft', $this->conversation());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('topic'))) {
            $this->merge(['topic' => preg_replace('/\s+/', ' ', trim($this->input('topic')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $extensions = implode(',', config('sintesa.uploads.draft_extensions'));
        $presentationExtensions = implode(',', config('sintesa.uploads.presentation_extensions'));

        return [
            'stage' => [
                'required',
                Rule::enum(DocumentStage::class)->only(DocumentStage::availableFor($this->conversation()->thesis->studyProgram->level)),
            ],
            'topic' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', "extensions:{$extensions}", "mimes:{$extensions}", 'max:'.config('sintesa.uploads.max_kilobytes')],
            /* Optional slides sent with the draft. */
            'presentation' => ['nullable', 'file', "extensions:{$presentationExtensions}", "mimes:{$presentationExtensions}", 'max:'.config('sintesa.uploads.max_kilobytes')],
            'notes' => ['nullable', 'string', 'max:2000'],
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
            'stage' => __('validation.attributes.document_stage'),
            'topic' => __('validation.attributes.document_topic'),
            'file' => __('validation.attributes.draft_file'),
            'presentation' => __('validation.attributes.presentation_file'),
            'notes' => __('validation.attributes.draft_notes'),
        ];
    }

    public function conversation(): Conversation
    {
        /** @var Conversation $conversation */
        $conversation = $this->route('conversation');

        return $conversation;
    }
}
