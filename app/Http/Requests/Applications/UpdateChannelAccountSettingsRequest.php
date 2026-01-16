<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChannelAccountSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'merchant_id' => 'required|string|max:255',
            'parent_merchant_id' => 'nullable|string|max:255',
            'creation_flow' => 'required|string|in:OLD,NEW',
            'incorporation_date' => 'required|date_format:Y-m-d',
            'terminal_vendor' => 'required|string|max:255',
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->creation_flow !== null) {
            $this->merge([
                'creation_flow' => strtoupper($this->creation_flow),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'merchant_id.required' => 'Merchant ID is required.',
            'merchant_id.string' => 'Merchant ID must be a string.',
            'merchant_id.max' => 'Merchant ID must not exceed 255 characters.',
            'parent_merchant_id.string' => 'Parent merchant ID must be a string.',
            'parent_merchant_id.max' => 'Parent merchant ID must not exceed 255 characters.',
            'creation_flow.required' => 'Creation flow is required.',
            'creation_flow.in' => 'Creation flow must be either OLD or NEW.',
            'incorporation_date.required' => 'Incorporation date is required.',
            'incorporation_date.date_format' => 'Incorporation date must be in Y-m-d format.',
            'terminal_vendor.required' => 'Terminal vendor is required.',
            'terminal_vendor.string' => 'Terminal vendor must be a string.',
            'terminal_vendor.max' => 'Terminal vendor must not exceed 255 characters.',
        ];
    }
}
