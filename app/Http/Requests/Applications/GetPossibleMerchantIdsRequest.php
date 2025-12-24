<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class GetPossibleMerchantIdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search_company' => 'required|string|min:1|max:255',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('GetPossibleMerchantIdsRequest validation error', ['request_class' => static::class, 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422)
        );
    }
}
