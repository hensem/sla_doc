<?php

namespace App\Http\Requests\ChannelOnBoard;

class ExportSubmissionDataRequest extends ChannelOnBoardFormRequest
{
    protected function prepareForValidation()
    {
        $this->merge([
            'submission_batch' => $this->route('submission_batch'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_batch' => 'required|integer|min:1',
        ];
    }
}
