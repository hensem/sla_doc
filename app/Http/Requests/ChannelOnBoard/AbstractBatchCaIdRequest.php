<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class AbstractBatchCaIdRequest extends FormRequest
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

    protected function failedValidation(Validator $validator): void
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
