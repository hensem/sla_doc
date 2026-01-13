<?php

namespace App\Http\Requests\DocumentInfo;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'application_id' => 'required|integer|min:1',
            'document' => 'required|array|min:1',
            'document.*.document_type_id' => 'required|integer|min:1',
            'document.*.file' => 'required|file|max:1048576|mimes:pdf,jpg,jpeg,png', // 1GB max, allowed file types
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UploadDocumentRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422)
        );
    }
}
