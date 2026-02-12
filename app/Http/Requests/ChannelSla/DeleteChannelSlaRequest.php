<?php

namespace App\Http\Requests\ChannelSla;

class DeleteChannelSlaRequest extends ChannelSlaFormRequest
{
    public function rules(): array
    {
        return [
            'reminder_id' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'reminder_id.required' => 'reminder_id is required',
        ];
    }
}

