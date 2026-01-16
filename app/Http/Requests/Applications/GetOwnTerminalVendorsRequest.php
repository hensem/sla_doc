<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;

class GetOwnTerminalVendorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sales_pic' => 'required|string|max:255',
            'region' => 'nullable|string|regex:/^[A-Z]{2}$/',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'region' => $this->region ?: 'MY',
        ]);
    }
}
