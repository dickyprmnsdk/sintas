<?php

namespace App\Http\Requests\Supervision;

use App\Enums\ApprovalStage;
use App\Models\Conversation;
use App\Models\Document;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStageApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('supervise', $this->conversation());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $thesisDocumentIds = Document::query()
            ->where('thesis_id', $this->conversation()->thesis_id)
            ->pluck('id')
            ->all();

        return [
            'stage' => [
                'required',
                Rule::enum(ApprovalStage::class)->only(ApprovalStage::approvableFor($this->conversation()->thesis)),
            ],
            /* The approved draft must belong to this thesis. */
            'document_version_id' => [
                'required',
                'integer',
                Rule::exists('document_versions', 'id')->whereIn('document_id', $thesisDocumentIds),
            ],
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
            'stage' => __('validation.attributes.approval_stage'),
            'document_version_id' => __('validation.attributes.approved_draft'),
        ];
    }

    public function conversation(): Conversation
    {
        /** @var Conversation $conversation */
        $conversation = $this->route('conversation');

        return $conversation;
    }
}
