<?php

namespace App\Http\Requests\ManualChannelTrigger;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TriggerChannelSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => 'required|in:MB2U_QRPay-Pull,MB2U_QRPay-Push',
            'country' => 'sometimes|string|max:2',
            'sales_pic' => 'sometimes|string|nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'channel.required' => 'Channel is required.',
            'channel.in' => 'Channel must be either MB2U_QRPay-Pull or MB2U_QRPay-Push.',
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
