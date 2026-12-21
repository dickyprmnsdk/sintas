<?php

namespace App\Http\Requests\Dosen;

use App\Models\RubricVersion;
use App\Models\Schedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Scores (0–100) for every component of the schedule's rubric.
 */
class StoreAssessmentRequest extends FormRequest
{
    /**
     * Only an assessor of the schedule may submit scores.
     */
    public function authorize(): bool
    {
        return $this->assessor() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scores' => ['required', 'array'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The event must have started, the result must still be open, and every
     * rubric component needs a score.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $schedule = $this->schedule();

                if ($schedule->published_at === null || $schedule->starts_at->isFuture()) {
                    $validator->errors()->add('scores', __('validation.custom.assessment_not_started'));

                    return;
                }

                if ($schedule->result()->exists()) {
                    $validator->errors()->add('scores', __('validation.custom.assessment_finalized'));

                    return;
                }

                if ($schedule->rubric_version_id === null) {
                    /* The first scores fix the rubric for every assessor of this schedule. */
                    $period = $schedule->registration->activityPeriod;
                    $current = RubricVersion::current($period->type, $period->study_program_id);

                    if ($current !== null) {
                        $schedule->update(['rubric_version_id' => $current->id]);
                        $schedule->unsetRelation('rubricVersion');
                    }
                }

                $componentIds = $schedule->rubricVersion?->components()->pluck('id')->map(fn ($id): int => (int) $id)->all() ?? [];

                if ($componentIds === []) {
                    $validator->errors()->add('scores', __('validation.custom.rubric_missing'));

                    return;
                }

                $given = array_map('intval', array_keys((array) $this->input('scores', [])));
                sort($given);
                sort($componentIds);

                if ($given !== $componentIds) {
                    $validator->errors()->add('scores', __('validation.custom.assessment_incomplete'));
                }
            },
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
            'scores.*' => __('validation.attributes.score'),
        ];
    }

    /**
     * @return array{lecturer_id: int, role: string, position: int}|null
     */
    public function assessor(): ?array
    {
        $lecturerId = $this->user()->lecturer->id ?? null;

        foreach ($this->schedule()->assessors() as $assessor) {
            if ($assessor['lecturer_id'] === $lecturerId) {
                return $assessor;
            }
        }

        return null;
    }

    /**
     * @return array<int, float>
     */
    public function scores(): array
    {
        $scores = [];

        foreach ((array) $this->validated('scores') as $componentId => $score) {
            $scores[(int) $componentId] = (float) $score;
        }

        return $scores;
    }

    public function schedule(): Schedule
    {
        /** @var Schedule $schedule */
        $schedule = $this->route('schedule');

        return $schedule;
    }
}
