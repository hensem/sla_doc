<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Foundation\Http\FormRequest;

class SendUrgentReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_id' => 'required|integer|min:1',
        ];
    }
}
