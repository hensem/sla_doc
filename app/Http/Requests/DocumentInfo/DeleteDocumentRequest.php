<?php

namespace App\Http\Requests\DocumentInfo;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DeleteDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document_infos_ids' => 'required|array|min:1',
            'document_infos_ids.*' => 'required|integer|min:1',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        LogService::warning('DeleteDocumentRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422)
        );
    }
}
