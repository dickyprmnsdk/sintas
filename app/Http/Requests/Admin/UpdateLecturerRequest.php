<?php

namespace App\Http\Requests\Admin;

use App\Models\Lecturer;

/**
 * Same rules as creating. Lecturers synced from SEVIMA cannot be edited here,
 * since the next sync would overwrite the change.
 */
class UpdateLecturerRequest extends StoreLecturerRequest
{
    public function authorize(): bool
    {
        /** @var Lecturer $lecturer */
        $lecturer = $this->route('lecturer');

        return $lecturer->sevima_id === null;
    }
}
