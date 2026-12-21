<?php

namespace App\Http\Requests\Admin;

class BulkDestroyPermissionsRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'permissions';
    }
}
