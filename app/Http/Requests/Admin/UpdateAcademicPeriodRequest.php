<?php

namespace App\Http\Requests\Admin;

/**
 * Same rules as creating; the unique code check ignores the period being edited.
 */
class UpdateAcademicPeriodRequest extends StoreAcademicPeriodRequest {}
