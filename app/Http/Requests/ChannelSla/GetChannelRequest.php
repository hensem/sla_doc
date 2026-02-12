<?php

namespace App\Http\Requests\ChannelSla;

use Illuminate\Validation\Rule;

class GetChannelRequest extends ChannelSlaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'onboard_type' => $this->route('parameter') ?? $this->input('onboard_type'),
        ]);
    }

    public function rules(): array
    {
        return [
            'onboard_type' => ['required', Rule::in(['direct', 'manual', 'api'])],
        ];
    }

    public function messages(): array
    {
        return [
            'onboard_type.required' => 'onboard_type is required',
            'onboard_type.in' => 'onboard_type must be direct, manual or api',
        ];
    }
}
