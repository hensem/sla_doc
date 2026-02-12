<?php

namespace App\Http\Requests\ChannelSla;

use Illuminate\Validation\Rule;

class CreateChannelSlaRequest extends ChannelSlaFormRequest
{
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string'],
            'type' => ['required', Rule::in(['cron', 'manual'])],
            'reminder_days' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string'],
            'subject' => ['required', 'string'],
            'body' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'channel.required' => 'channel is required',
            'type.required' => 'type is required',
            'type.in' => 'type must be cron or manual',
            'reminder_days.required' => 'reminder_days is required',
            'reminder_days.integer' => 'reminder_days must be integer greater than 0',
            'reminder_days.min' => 'reminder_days must be integer greater than 0',
            'title.required' => 'title is required',
            'title.string' => 'title must be a string',
            'subject.required' => 'subject is required',
            'subject.string' => 'subject must be a string',
            'body.required' => 'body is required',
            'body.string' => 'body must be a string',
        ];
    }
}

