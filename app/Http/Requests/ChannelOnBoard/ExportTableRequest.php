<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Foundation\Http\FormRequest;

class ExportTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'table' => ['required', 'string', 'in:submission,application'],
            'onboard_type' => ['required', 'string', 'in:manual'],
            'filter' => ['nullable', 'array'],
            'order' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'table.required' => 'The table parameter is required.',
            'table.in' => 'Invalid table parameter. Must be "submission" or "application".',
            'onboard_type.required' => 'The onboard_type parameter is required.',
            'onboard_type.in' => 'Invalid onboard_type parameter. Must be "manual".',
        ];
    }
}
