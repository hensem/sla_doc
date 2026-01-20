<?php

namespace App\Http\Requests\Task;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SetFinalAppStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'application_id' => 'required|integer|exists:rds_eform.applications,applications_id',
            'approval_status' => 'required|in:approve,reject',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        LogService::warning('SetFinalAppStatusRequest validation error', ['request_class' => static::class, 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
