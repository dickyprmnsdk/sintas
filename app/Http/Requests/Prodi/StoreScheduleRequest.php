<?php

namespace App\Http\Requests\Prodi;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Registration;
use App\Models\Schedule;
use App\Services\Scheduling\ScheduleConflicts;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Time, room, and meeting link of a verified registration's seminar or
 * defense. A slot that clashes with a room, lecturer, or student is refused.
 */
class StoreScheduleRequest extends FormRequest
{
    /**
     * Only a Sekprodi of the registration's program schedules it.
     */
    public function authorize(): bool
    {
        return $this->user()->managesProgram(Role::Sekprodi, $this->registration()->activityPeriod->study_program_id);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'room_id' => $this->filled('room_id') ? $this->input('room_id') : null,
            'meeting_url' => $this->filled('meeting_url') ? trim((string) $this->input('meeting_url')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'meeting_url' => ['nullable', 'url:https,http', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $registration = $this->registration();

                if ($registration->status !== RegistrationStatus::Verified) {
                    $validator->errors()->add('starts_at', __('validation.custom.schedule_needs_verification'));

                    return;
                }

                if (! $registration->thesis->hasFullPanelFor($registration->activityPeriod->type)) {
                    $validator->errors()->add('starts_at', __('validation.custom.schedule_needs_examiners'));

                    return;
                }

                if ($this->input('room_id') === null && $this->input('meeting_url') === null) {
                    $validator->errors()->add('room_id', __('validation.custom.schedule_needs_place'));

                    return;
                }

                $isNewTime = $registration->schedule === null || ! $registration->schedule->starts_at->equalTo($this->startsAt());

                if ($isNewTime && $this->startsAt()->lt(Schedule::earliestAnnouncedStart())) {
                    $validator->errors()->add('starts_at', __('validation.custom.schedule_notice_too_short', ['days' => config('sintesa.schedule_notice_days')]));

                    return;
                }

                $conflicts = app(ScheduleConflicts::class)->find(
                    $registration,
                    $this->startsAt(),
                    $this->endsAt(),
                    $this->input('room_id') === null ? null : (int) $this->input('room_id'),
                    $registration->schedule?->id,
                );

                if ($conflicts !== []) {
                    /* One message so every clash reaches the form, one per line. */
                    $validator->errors()->add('starts_at', implode("\n", $conflicts));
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
            'starts_at' => __('validation.attributes.starts_at'),
            'ends_at' => __('validation.attributes.ends_at'),
            'room_id' => __('validation.attributes.room'),
            'meeting_url' => __('validation.attributes.room_meeting_url'),
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('starts_at'));
    }

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('ends_at'));
    }

    public function registration(): Registration
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');

        return $registration;
    }
}
