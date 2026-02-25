<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Validation\Rule;

class ExportTableRequest extends ChannelOnBoardFormRequest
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
            'filter.submission_id' => 'nullable|integer|min:1',
            'filter.submission_date' => 'nullable|array',
            'filter.submission_date.from' => 'nullable|date',
            'filter.submission_date.to' => 'nullable|date|after_or_equal:filter.submission_date.from',
            'filter.last_reply_date' => 'nullable|array',
            'filter.last_reply_date.from' => 'nullable|date',
            'filter.last_reply_date.to' => 'nullable|date|after_or_equal:filter.last_reply_date.from',
            'filter.submission_status' => 'nullable|array',
            'filter.submission_status.*' => 'nullable|string|in:SUBMITTED,PARTIALLY_REPLIED,REPLIED',
            'filter.channel' => 'nullable|string|max:50',
            'filter.country' => 'nullable|string|max:10',
            'filter.channel_status' => 'nullable|string|max:50',
            'filter.merchant_id' => 'nullable|string|max:50',
            'filter.onboard_date' => 'nullable|array',
            'filter.onboard_date.from' => 'nullable|date',
            'filter.onboard_date.to' => 'nullable|date|after_or_equal:filter.onboard_date.from',
            'filter.onboard_id' => 'nullable|integer|min:1',
            'filter.company_type' => 'nullable|string|max:50',
            'filter.parent_mid' => 'nullable|string|max:50',
            'filter.sla' => 'nullable|array',
            'filter.sla.min' => 'nullable|integer|min:0',
            'filter.sla.max' => 'nullable|integer|min:0|gte:filter.sla.min',
            'filter.total_reply' => 'nullable|array',
            'filter.total_reply.min' => 'nullable|integer|min:0',
            'filter.total_reply.max' => 'nullable|integer|min:0|gte:filter.total_reply.min',
            'filter.total_application' => 'nullable|array',
            'filter.total_application.min' => 'nullable|integer|min:0',
            'filter.total_application.max' => 'nullable|integer|min:0|gte:filter.total_application.min',
            'order' => ['nullable', 'array'],
            'order.*.by' => [
                'nullable',
                'string',
                Rule::in([
                    'submission_id', 'submission_date', 'last_reply_date', 'submission_status',
                    'channel', 'country', 'total_application', 'total_reply', 'sla',
                    'application_id', 'merchant_id', 'channel_status', 'parent_mid',
                    'onboard_date', 'company_type',
                ]),
            ],
            'order.*.in' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }

    public function messages(): array
    {
        return [
            'table.required' => 'The table parameter is required.',
            'table.in' => 'Invalid table parameter. Must be "submission" or "application".',
            'onboard_type.required' => 'The onboard_type parameter is required.',
            'onboard_type.in' => 'Invalid onboard_type parameter. Must be "manual".',
            'order.*.by.in' => 'Invalid sort field specified.',
            'order.*.in.in' => 'Sort direction must be either asc or desc.',
        ];
    }
}
