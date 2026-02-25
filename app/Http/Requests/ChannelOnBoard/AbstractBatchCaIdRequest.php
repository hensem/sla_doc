<?php

namespace App\Http\Requests\ChannelOnBoard;

abstract class AbstractBatchCaIdRequest extends ChannelOnBoardFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ca_id' => ['required', 'array', 'min:1'],
            'ca_id.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
