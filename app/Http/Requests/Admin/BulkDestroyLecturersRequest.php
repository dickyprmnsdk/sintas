<?php

namespace App\Http\Requests\Admin;

class BulkDestroyLecturersRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'lecturers';
    }
}
