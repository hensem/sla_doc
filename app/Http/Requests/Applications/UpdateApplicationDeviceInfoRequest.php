<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationDeviceInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'device_infos_id' => 'required|integer',
            'store_infos_id' => 'required|integer', // Assuming this is passed to link to StoreInfo
            'merchant_store_id' => 'nullable|string|max:255',
            'merchant_store_name' => 'nullable|string|max:255',
            'appcode' => 'nullable|string|max:255',
            'merchant_terminal_mid' => 'nullable|string|max:255',
            'merchant_terminal_tid' => 'nullable|string|max:255',
            'merchantID' => 'nullable|string|max:255',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationDeviceInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
