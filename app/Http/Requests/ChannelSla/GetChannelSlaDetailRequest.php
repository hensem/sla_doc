<?php

namespace App\Http\Requests\ChannelSla;

class GetChannelSlaDetailRequest extends ChannelSlaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'reminder_id' => $this->route('reminder_id'),
        ]);
    }

    public function rules(): array
    {
        return [
            'reminder_id' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'reminder_id.required' => 'reminder_id is required',
        ];
    }
}
