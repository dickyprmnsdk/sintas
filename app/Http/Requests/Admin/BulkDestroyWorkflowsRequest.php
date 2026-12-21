<?php

namespace App\Http\Requests\Admin;

class BulkDestroyWorkflowsRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'workflows';
    }
}
