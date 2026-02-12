<?php

namespace App\Http\Requests\ChannelSla;

class GetChannelSlaRequest extends ChannelSlaFormRequest
{
    protected function prepareForValidation()
    {
        $this->merge([
            'channel' => $this->route('channel') ?? $this->input('channel'),
        ]);
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'channel.required' => 'Channel parameter is required',
        ];
    }
}

