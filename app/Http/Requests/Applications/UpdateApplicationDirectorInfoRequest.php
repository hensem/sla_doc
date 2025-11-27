<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateApplicationDirectorInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'director_infos_id' => 'nullable|integer',
            'director_infos_name' => 'nullable|string|max:150',
            'director_infos_nationality' => 'nullable|string|max:50',
            'director_types_id' => 'nullable|integer',
            'director_infos_nric' => 'nullable|string|max:150',
            'director_infos_share' => 'nullable|numeric|between:0,999.99',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateApplicationDirectorInfoRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
