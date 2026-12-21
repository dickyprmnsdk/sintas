<?php

namespace App\Http\Requests\Admin;

class BulkDestroyAcademicPeriodsRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'academic_periods';
    }
}
