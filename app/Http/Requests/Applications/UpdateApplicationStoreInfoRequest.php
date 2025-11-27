<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationStoreInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'stores_infos_id' => 'nullable|integer',
            'store_type' => 'nullable|in:store_adrs,deploy_adrs',
            'store_adrs_id' => 'nullable|integer',
            'create_date' => 'nullable|date',
            'modify_date' => 'nullable|date',
            'store_street_name' => 'nullable|string|max:255',
            'store_post_code' => 'nullable|string|max:10',
            'store_city' => 'nullable|string|max:100',
            'store_state' => 'nullable|string|max:100',
            'merchantID' => 'nullable|string|max:100',
            'appcode' => 'nullable|string|max:100',
            'merchant_store_id' => 'nullable|string|max:32',
            'merchant_store_name' => 'nullable|string|max:200',
            'number_of_terminals' => 'nullable|integer',
            'own_bank' => 'nullable|in:0,1',
            'bank_id' => 'nullable|integer',
            'bank_accname' => 'nullable|string|max:255',
            'bank_accno' => 'nullable|string|max:64',
            'bank_acctype' => 'nullable|in:1,2,3,4',
            'bank_status' => 'nullable|in:Pending,Submitted,Matched,Not Matched',
            'bank_history' => 'nullable|string',
            'store_pic' => 'nullable|string|max:64',
            'store_email' => 'nullable|string|max:100',
            'store_mobile' => 'nullable|string|max:32',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationStoreInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
