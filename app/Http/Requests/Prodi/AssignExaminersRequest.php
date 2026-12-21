<?php

namespace App\Http\Requests\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Models\Lecturer;
use App\Models\Thesis;
use App\Services\Scheduling\ExaminerWorkload;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignExaminersRequest extends FormRequest
{
    /**
     * Only a Kaprodi of the thesis's program assigns its examiners; the
     * route already requires `assign-examiner-assignments`.
     */
    public function authorize(): bool
    {
        return $this->user()->managesProgram(Role::Kaprodi, $this->thesis()->study_program_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'examiner_1_id' => ['required', 'integer', Rule::exists('lecturers', 'id')],
            /* A proposal seminar has one examiner; a final defense needs both. */
            'examiner_2_id' => $this->hasSecondExaminer()
                ? ['required', 'integer', 'different:examiner_1_id', Rule::exists('lecturers', 'id')]
                : ['prohibited'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'confirm_over_quota' => ['boolean'],
        ];
    }

    /**
     * Examiners cannot be the student's supervisors, replacing an examiner
     * needs a reason, and choosing a lecturer at the examination quota
     * requires confirmation.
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

                $supervisorIds = $this->thesis()->activeSupervisorAssignments()->pluck('lecturer_id')->map(fn ($id): int => (int) $id)->all();

                foreach ($this->lecturerIdsByPosition() as $position => $lecturerId) {
                    if (in_array($lecturerId, $supervisorIds, true)) {
                        $validator->errors()->add("examiner_{$position}_id", __('validation.custom.examiner_is_supervisor'));
                    }
                }

                $stage = $this->thesis()->examinerStage();

                if ($validator->errors()->isNotEmpty() || $stage === null) {
                    return;
                }

                $current = $this->thesis()->activeExaminersFor($stage)->get()->keyBy('position');
                $replacesSomeone = $current->contains(fn ($assignment): bool => $assignment->lecturer_id !== $this->lecturerIdsByPosition()[$assignment->position]);

                if ($replacesSomeone && blank($this->input('reason'))) {
                    $validator->errors()->add('reason', __('validation.custom.replacement_reason_required'));

                    return;
                }

                if ($this->boolean('confirm_over_quota')) {
                    return;
                }

                $workload = app(ExaminerWorkload::class);
                $overQuota = collect($this->lecturerIdsByPosition())
                    ->reject(fn (int $lecturerId, int $position): bool => $current->get($position)?->lecturer_id === $lecturerId)
                    ->filter(fn (int $lecturerId): bool => $workload->isFull($lecturerId))
                    ->values();

                if ($overQuota->isNotEmpty()) {
                    $validator->errors()->add('over_quota', __('validation.custom.examiner_over_quota', [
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
            'examiner_2_id.different' => __('validation.custom.examiners_must_differ'),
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
            'examiner_1_id' => __('validation.attributes.examiner_1'),
            'examiner_2_id' => __('validation.attributes.examiner_2'),
            'reason' => __('validation.attributes.replacement_reason'),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function lecturerIdsByPosition(): array
    {
        $ids = [1 => (int) $this->input('examiner_1_id')];

        if ($this->hasSecondExaminer()) {
            $ids[2] = (int) $this->input('examiner_2_id');
        }

        return $ids;
    }

    private function hasSecondExaminer(): bool
    {
        return in_array(2, ($this->thesis()->examinerStage() ?? ApprovalStage::FinalDefense)->examinerPositions(), true);
    }

    private function thesis(): Thesis
    {
        /** @var Thesis $thesis */
        $thesis = $this->route('thesis');

        return $thesis;
    }
}
