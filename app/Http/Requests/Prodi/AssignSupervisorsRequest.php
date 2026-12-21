<?php

namespace App\Http\Requests\Prodi;

use App\Models\Lecturer;
use App\Models\Thesis;
use App\Services\Supervision\SupervisorWorkload;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignSupervisorsRequest extends FormRequest
{
    /**
     * Only a Kaprodi of the thesis's program may assign its supervisors.
     */
    public function authorize(): bool
    {
        return $this->user()->can('assignSupervisors', $this->thesis());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'supervisor_1_id' => ['required', 'integer', Rule::exists('lecturers', 'id')],
            'supervisor_2_id' => ['required', 'integer', 'different:supervisor_1_id', Rule::exists('lecturers', 'id')],
            'reason' => ['nullable', 'string', 'max:1000'],
            'confirm_over_quota' => ['boolean'],
        ];
    }

    /**
     * Replacing a current supervisor requires a reason for the record, and
     * choosing a lecturer at the supervision quota requires confirmation.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $current = $this->thesis()->activeSupervisorAssignments()->get()->keyBy('position');
                $replacesSomeone = $current->contains(fn ($assignment): bool => $assignment->lecturer_id !== $this->lecturerIdsByPosition()[$assignment->position]);

                if ($replacesSomeone && blank($this->input('reason'))) {
                    $validator->errors()->add('reason', __('validation.custom.replacement_reason_required'));

                    return;
                }

                if ($this->boolean('confirm_over_quota')) {
                    return;
                }

                $workload = app(SupervisorWorkload::class);
                $overQuota = collect($this->lecturerIdsByPosition())
                    ->reject(fn (int $lecturerId, int $position): bool => $current->get($position)?->lecturer_id === $lecturerId)
                    ->filter(fn (int $lecturerId): bool => $workload->isFull($lecturerId))
                    ->values();

                if ($overQuota->isNotEmpty()) {
                    $validator->errors()->add('over_quota', __('validation.custom.supervisor_over_quota', [
                        'names' => Lecturer::query()->whereKey($overQuota->all())->orderBy('name')->pluck('name')->join(', '),
                        'max' => $workload->quota(),
                    ]));
                }
            },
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
            'supervisor_2_id.different' => __('validation.custom.supervisors_must_differ'),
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
            'supervisor_1_id' => __('validation.attributes.supervisor_1'),
            'supervisor_2_id' => __('validation.attributes.supervisor_2'),
            'reason' => __('validation.attributes.replacement_reason'),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function lecturerIdsByPosition(): array
    {
        return [
            1 => (int) $this->input('supervisor_1_id'),
            2 => (int) $this->input('supervisor_2_id'),
        ];
    }

    private function thesis(): Thesis
    {
        /** @var Thesis $thesis */
        $thesis = $this->route('thesis');

        return $thesis;
    }
}
