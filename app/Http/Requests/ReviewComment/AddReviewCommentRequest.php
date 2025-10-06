<?php

namespace App\Http\Requests\ReviewComment;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddReviewCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applications_id' => 'required|integer',
            'rc_category' => ['required', 'in:1,2,3'],
            'rc_parent_id' => 'required_if:is_reply,true|integer',
            'comment' => 'required|string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('AddReviewCommentRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }
}
