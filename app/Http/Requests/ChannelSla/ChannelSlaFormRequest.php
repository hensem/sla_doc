<?php

namespace App\Http\Requests\ChannelSla;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use stdClass;

abstract class ChannelSlaFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator)
    {
        $message = (string) $validator->errors()->first();

        throw new HttpResponseException(response()->json([
            'data' => [
                'code' => 'ERROR',
                'message' => $message,
                'body' => new stdClass,
            ],
        ], 400));
    }
}
