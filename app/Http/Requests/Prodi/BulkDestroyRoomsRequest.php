<?php

namespace App\Http\Requests\Prodi;

use App\Http\Requests\Admin\BulkDestroyRequest;

class BulkDestroyRoomsRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'rooms';
    }
}
