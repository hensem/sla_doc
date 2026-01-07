<?php

namespace App\Http\Requests\Task;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAppTaskStatusRequest extends FormRequest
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
            'data' => 'required|array|min:1',

            'data.*.applications_id' => 'required|integer',
            'data.*.task_id' => 'required|integer',
            'data.*.app_task_pic' => 'required|string',
            'data.*.app_task_assigned_by' => 'required|string',
            'data.*.app_task_assigned_at' => 'required|date_format:Y-m-d H:i:s',
            'data.*.app_task_status' => 'required|string|in:Pending,In_Progress,Completed,Cancelled',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateAppTaskStatusRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
