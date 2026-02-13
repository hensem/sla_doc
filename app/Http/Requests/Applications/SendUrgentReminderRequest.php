<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;

class SendUrgentReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('submission_id') && $this->has('submission_batch')) {
            $this->merge([
                'submission_id' => $this->input('submission_batch'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'submission_id' => 'required|integer|min:1',
        ];
    }
}
