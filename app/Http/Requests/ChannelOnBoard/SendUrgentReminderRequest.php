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

    public function messages(): array
    {
        return [
            'submission_id.required' => 'The submission_id field is required.',
            'submission_id.integer' => 'The submission_id must be an integer.',
            'submission_id.min' => 'The submission_id must be at least 1.',
        ];
    }
}
