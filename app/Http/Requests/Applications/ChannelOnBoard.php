<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChannelOnBoard extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filters' => 'nullable|array',
            'filters.channel' => 'nullable|string|max:50',
            'filters.country' => 'nullable|string|max:10',
            'filters.submission_status' => 'nullable|string|max:50',
            'filters.submission_date_from' => 'nullable|date',
            'filters.submission_date_to' => 'nullable|date|after_or_equal:filters.submission_date_from',
            'filters.submission_id' => 'nullable|integer|min:1',
            'filters.application_id' => 'nullable|integer|min:1',
            'filters.merchantID' => 'nullable|string|max:50',
            'filters.type' => 'nullable|string|max:50',
            'filters.fpx_type' => 'nullable|string|max:50',
            'filters.request_date_from' => 'nullable|date',
            'filters.request_date_to' => 'nullable|date|after_or_equal:filters.request_date_from',

            'sorting' => 'nullable|array',
            'sorting.sort_by' => [
                'nullable',
                'string',
                Rule::in([
                    'submission_id', 'channel', 'country', 'total_application',
                    'total_reply', 'submission_date', 'last_reply_date',
                    'submission_status', 'created_at', 'updated_at',
                    'submission_batch', 'application_id', 'channel_status',
                    'parent_mid', 'merchant_id', 'onboard_date', 'onboard_country', 'company_type',
                    'request_date', 'sla',
                ]),
            ],
            'sorting.sort_direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],

            'pagination' => 'nullable|array',
            'pagination.per_page' => 'nullable|integer|min:1|max:100',
            'pagination.page' => 'nullable|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'pagination.per_page.max' => 'Maximum items per page is 100 to prevent performance issues.',
            'sorting.sort_by.in' => 'Invalid sort field specified.',
            'sorting.sort_direction.in' => 'Sort direction must be either asc or desc.',
        ];
    }
}
