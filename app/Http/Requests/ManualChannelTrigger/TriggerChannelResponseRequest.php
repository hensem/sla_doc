<?php

namespace App\Http\Requests\ManualChannelTrigger;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TriggerChannelResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => 'required|string|in:MB2U_QRPay-Pull,MB2U_QRPay-Push',
            'submission_id' => 'required|integer|exists:rds_eform.channel_application_submission,submission_id',
            'response_status' => 'required|string|in:success,partial,failed',
        ];
    }

    public function messages(): array
    {
        return [
            'channel.required' => 'Channel is required.',
            'channel.in' => 'Channel must be either MB2U_QRPay-Pull or MB2U_QRPay-Push.',
            'submission_id.required' => 'Submission ID is required.',
            'submission_id.exists' => 'Submission ID does not exist.',
            'response_status.required' => 'Response status is required.',
            'response_status.in' => 'Response status must be success, partial, or failed.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
