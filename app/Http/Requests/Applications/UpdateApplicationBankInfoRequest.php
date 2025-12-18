<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationBankInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'bank_infos_id' => 'nullable|integer',
            'banks_id' => 'nullable|integer',
            'bank_infos_acctype' => 'nullable|in:1,2,3,4',
            'bank_infos_accno' => 'nullable|string|max:64',
            'bank_infos_accname' => 'nullable|string|max:256',
            'settlement_currency' => 'nullable|string|max:5',
            'settlement_fee' => 'nullable|numeric|between:0,99999999.99',
            'bank_infos_status' => 'nullable|in:Pending,Submitted,Matched,Not Matched',
            'bank_infos_history' => 'nullable|string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationBankInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
