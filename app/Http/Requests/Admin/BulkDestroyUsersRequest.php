<?php

namespace App\Http\Requests\Admin;

class BulkDestroyUsersRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'users';
    }
}
