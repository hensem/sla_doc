<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddToResubmitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ca_id' => ['required', 'array', 'min:1'],
            'ca_id.*' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'ca_id.required' => 'The ca_id parameter is required.',
            'ca_id.array' => 'The ca_id must be an array.',
            'ca_id.min' => 'At least one ca_id is required.',
            'ca_id.*.required' => 'Each ca_id is required.',
            'ca_id.*.integer' => 'Each ca_id must be an integer.',
            'ca_id.*.min' => 'Each ca_id must be at least 1.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => $validator->errors()->first(),
                    'body' => $validator->errors()->toArray(),
                ],
            ], 422)
        );
    }
}
