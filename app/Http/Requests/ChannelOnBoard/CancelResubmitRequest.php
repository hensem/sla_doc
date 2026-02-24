<?php

namespace App\Http\Requests\ChannelOnBoard;

class CancelResubmitRequest extends AbstractBatchCaIdRequest
{
    public function messages(): array
    {
        return [
            'ca_id.required' => 'The ca_id field is required.',
            'ca_id.array' => 'The ca_id must be an array.',
            'ca_id.min' => 'The ca_id must contain at least one item.',
            'ca_id.*.required' => 'Each ca_id is required.',
            'ca_id.*.integer' => 'Each ca_id must be an integer.',
            'ca_id.*.min' => 'Each ca_id must be at least 1.',
        ];
    }
}
