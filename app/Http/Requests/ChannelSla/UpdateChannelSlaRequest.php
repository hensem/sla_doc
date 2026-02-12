<?php

namespace App\Http\Requests\ChannelSla;

use Illuminate\Validation\Rule;

class UpdateChannelSlaRequest extends ChannelSlaFormRequest
{
    public function rules(): array
    {
        return [
            'reminder_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', Rule::in(['cron', 'manual'])],
            'reminder_days' => ['required', 'integer'],
            'title' => ['required', 'string'],
            'subject' => ['required', 'string'],
            'body' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'reminder_id.required' => 'reminder_id is required',
            'type.required' => 'type is required',
            'type.in' => 'type must be cron or manual',
            'reminder_days.required' => 'reminder_days is required',
            'title.required' => 'title is required',
            'subject.required' => 'subject is required',
            'body.required' => 'body is required',
        ];
    }
}

