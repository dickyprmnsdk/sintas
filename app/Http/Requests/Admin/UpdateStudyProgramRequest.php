<?php

namespace App\Http\Requests\Admin;

/**
 * Same rules as creating; the unique code check ignores the program being edited.
 */
class UpdateStudyProgramRequest extends StoreStudyProgramRequest {}
