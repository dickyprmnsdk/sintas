<?php

namespace App\Http\Requests\Admin;

class BulkDestroyDocumentTypesRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'document_types';
    }
}
