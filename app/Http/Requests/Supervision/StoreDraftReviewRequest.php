<?php

namespace App\Http\Requests\Supervision;

use App\Enums\DraftReviewStatus;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDraftReviewRequest extends FormRequest
{
    /**
     * The supervisor of this conversation reviews a draft of this thesis,
     * once per version.
     */
    public function authorize(): bool
    {
        $conversation = $this->conversation();
        $documentVersion = $this->documentVersion();

        return $this->user()->can('supervise', $conversation)
            && $documentVersion->document->thesis_id === $conversation->thesis_id
            && DraftReview::query()
                ->where('document_version_id', $documentVersion->id)
                ->where('supervisor_assignment_id', $conversation->supervisor_assignment_id)
                ->doesntExist();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(DraftReviewStatus::class)],
            'notes' => [
                Rule::requiredIf(fn (): bool => $this->input('status') === DraftReviewStatus::RevisionRequested->value),
                'nullable',
                'string',
                'max:5000',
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
            'notes.required' => __('validation.custom.review_notes_required'),
        ];
    }

    public function conversation(): Conversation
    {
        /** @var Conversation $conversation */
        $conversation = $this->route('conversation');

        return $conversation;
    }

    public function documentVersion(): DocumentVersion
    {
        /** @var DocumentVersion $documentVersion */
        $documentVersion = $this->route('document_version');

        return $documentVersion;
    }
}
