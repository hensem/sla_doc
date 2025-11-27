<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationBusinessInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'company' => 'nullable|string|max:128',
            'compRegNo' => 'nullable|string|max:50',
            'compRegNo_old' => 'nullable|string|max:50',
            'company_types_title' => 'nullable|string|max:150',
            'transaction_type' => 'nullable|string|max:200',
            'brand_name' => 'nullable|string|max:128',
            'monthly_sales' => 'nullable|string|max:32',
            'average_billsize' => 'nullable|string|max:32',
            'terminal_owner' => 'nullable|in:OWN,RMS',
            'terminal_vendor' => 'nullable|string|max:50',
            'merchant_size_category' => 'nullable|in:KNR,KWR,NKWR,NKNR',
            'is_local_settlement' => 'nullable|in:1,0',
            'domain' => 'nullable|string|max:255',
            'domain_organization' => 'nullable|string|max:200',
            'address' => 'nullable|string',
            'postcode' => 'nullable|string|max:10',
            'country_id' => 'nullable|integer',
            'state' => 'nullable|string|max:64',
            'city' => 'nullable|string|max:128',
            'operating_address' => 'nullable|string',
            'operating_postcode' => 'nullable|string|max:10',
            'operating_country_id' => 'nullable|integer',
            'operating_state' => 'nullable|string|max:64',
            'operating_city' => 'nullable|string|max:128',
            'phone' => 'nullable|string|max:128',
            'incorporation_date' => 'nullable|date',
            'business_types' => 'nullable|string',
            'business_type_details' => 'nullable|string',
            'business_type_description' => 'nullable|string',
            'parent' => 'nullable|string|max:32',
            'sign_up_as' => 'nullable|array',
            'entity_type' => 'nullable|string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationBusinessInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
