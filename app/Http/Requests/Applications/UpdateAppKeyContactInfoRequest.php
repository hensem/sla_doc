<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAppKeyContactInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'PIC' => 'nullable|string|max:64',
            'picEmail' => 'nullable|string|email|max:100',
            'picEmail2' => 'nullable|string|email|max:100',
            'displayEmail' => 'nullable|string|email|max:100',
            'displayPhone' => 'nullable|string|max:32',
            'picMobile' => 'nullable|string|max:32',
            'picDesignation' => 'nullable|string|max:100',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateAppKeyContactInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
