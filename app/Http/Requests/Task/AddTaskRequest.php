<?php

namespace App\Http\Requests\Task;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddTaskRequest extends FormRequest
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
            'applications_id' => 'required|integer',
            'task_id' => 'required|integer',
            // 'app_task_pic'           => 'required|string',
            // 'app_task_assigned_by'   => 'required|string',
            'app_task_assigned_at' => 'nullable|date_format:Y-m-d H:i:s',
            'app_task_status' => 'required|in:Pending,In_Progress,Completed,Cancelled',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('AddTaskRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
