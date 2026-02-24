<?php

namespace App\Http\Requests\ChannelOnBoard;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ExportResponseDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('rds_eform.channel_application_response', 'submission_id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'submission_id.required' => 'The submission_id parameter is required.',
            'submission_id.integer' => 'The submission_id must be an integer.',
            'submission_id.min' => 'The submission_id must be at least 1.',
            'submission_id.exists' => 'The submission_id does not exist.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('ExportResponseDataRequest validation error', [
            'request_class' => static::class,
            'errors' => $validator->errors()->toArray(),
        ]);
        throw new HttpResponseException(
            response()->json([
                'code' => 422,
                'message' => $validator->errors()->first(),
            ], 422)
        );
    }
}
