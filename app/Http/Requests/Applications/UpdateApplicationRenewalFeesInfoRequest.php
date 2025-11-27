<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationRenewalFeesInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'renewalFee_charge_period' => 'nullable|string|max:32',
            'renewalFee_currency' => 'nullable|string|max:3',
            'renewalFee' => 'nullable|numeric|between:0,99999999.99',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationRenewalFeesInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
