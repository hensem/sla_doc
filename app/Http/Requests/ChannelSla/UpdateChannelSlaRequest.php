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
            'reminder_days' => [
                'required',
                'integer',
                Rule::when($this->input('type') === 'manual', ['min:0'], ['min:1']),
            ],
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
            'reminder_days.integer' => 'reminder_days must be an integer',
            'reminder_days.min' => 'reminder_days must be 0 for manual or >= 1 for cron',
            'title.required' => 'title is required',
            'subject.required' => 'subject is required',
            'body.required' => 'body is required',
        ];
    }
}
