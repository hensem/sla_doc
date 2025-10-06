<?php

namespace App\Http\Requests\ReviewComment;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class GetReviewCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'rc_id' => ['nullable', 'integer'],
            'rc_category' => ['nullable', 'in:1,2,3'],
            'is_deleted' => ['nullable', 'in:Y,N'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('GetReviewCommentRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
