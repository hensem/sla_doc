<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ChannelOnBoardFormRequest extends FormRequest
{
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
