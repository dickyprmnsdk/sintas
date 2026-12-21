<?php

namespace App\Http\Requests\Admin;

class BulkDestroyRolesRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'roles';
    }
}
