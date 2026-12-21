<?php

namespace App\Http\Requests\Admin;

class BulkDestroyNumberingSequencesRequest extends BulkDestroyRequest
{
    protected function table(): string
    {
        return 'numbering_sequences';
    }
}
