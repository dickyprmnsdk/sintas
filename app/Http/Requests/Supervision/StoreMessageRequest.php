<?php

namespace App\Http\Requests\Supervision;

use App\Models\Conversation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('send', $this->conversation());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('body'))) {
            $this->merge(['body' => trim($this->input('body')) === '' ? null : trim($this->input('body'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'required_without:attachment', 'string', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                'extensions:'.implode(',', config('sintesa.uploads.attachment_extensions')),
                'mimes:'.implode(',', config('sintesa.uploads.attachment_extensions')),
                'max:'.config('sintesa.uploads.max_kilobytes'),
            ],
            'reply_to_id' => [
                'nullable',
                'integer',
                Rule::exists('messages', 'id')->where('conversation_id', $this->conversation()->id),
            ],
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
            'body' => __('validation.attributes.message_body'),
            'attachment' => __('validation.attributes.attachment'),
        ];
    }

    public function conversation(): Conversation
    {
        /** @var Conversation $conversation */
        $conversation = $this->route('conversation');

        return $conversation;
    }
}
