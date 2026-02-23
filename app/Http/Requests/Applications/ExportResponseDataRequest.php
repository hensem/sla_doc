<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;

class ExportResponseDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_id' => ['required', 'integer', 'min:1', 'exists:channel_application_submission,submission_id'],
            'onboard_type' => ['required', 'string', 'in:manual'],
        ];
    }

    public function messages(): array
    {
        return [
            'submission_id.required' => 'The submission_id parameter is required.',
            'submission_id.integer' => 'The submission_id must be an integer.',
            'submission_id.min' => 'The submission_id must be at least 1.',
            'submission_id.exists' => 'The submission_id does not exist.',
            'onboard_type.required' => 'The onboard_type parameter is required.',
            'onboard_type.in' => 'Invalid onboard_type parameter. Must be "manual".',
        ];
    }
}
