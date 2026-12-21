<?php

namespace App\Http\Requests\Admin;

class BulkDestroyMenusRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'menus';
    }
}
