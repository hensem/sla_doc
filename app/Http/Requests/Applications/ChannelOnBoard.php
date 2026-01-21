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

    protected function prepareForValidation()
    {
        $order = $this->input('order', []);
        if (is_array($order)) {
            foreach ($order as &$orderItem) {
                if (isset($orderItem['in'])) {
                    $direction = strtolower((string) $orderItem['in']);
                    if (in_array($direction, ['asc', 'desc'], true)) {
                        $orderItem['in'] = $direction;
                    }
                }
            }
        }
        $this->merge(['order' => $order]);
    }

    public function rules(): array
    {
        return [
            'filter' => 'nullable|array',
            'filter.submission_batch' => 'nullable|integer|min:1',
            'filter.submission_date' => 'nullable|array',
            'filter.submission_date.from' => 'nullable|date',
            'filter.submission_date.to' => 'nullable|date|after_or_equal:filter.submission_date.from',
            'filter.last_reply_date' => 'nullable|array',
            'filter.last_reply_date.from' => 'nullable|date',
            'filter.last_reply_date.to' => 'nullable|date|after_or_equal:filter.last_reply_date.from',
            'filter.submission_status' => 'nullable|string|max:50',
            'filter.channel' => 'nullable|string|max:50',
            'filter.onboard_country' => 'nullable|string|max:10',
            'filter.channel_status' => 'nullable|string|max:50',
            'filter.merchant_id' => 'nullable|string|max:50',
            'filter.onboard_date' => 'nullable|array',
            'filter.onboard_date.from' => 'nullable|date',
            'filter.onboard_date.to' => 'nullable|date|after_or_equal:filter.onboard_date.from',

            'order' => 'nullable|array',
            'order.*.by' => [
                'nullable',
                'string',
                Rule::in([
                    'submission_batch', 'submission_date', 'last_reply_date', 'submission_status', 'channel',
                ]),
            ],
            'order.*.in' => ['nullable', 'string', Rule::in(['asc', 'desc'])],

            'pagination' => 'nullable|array',
            'pagination.page_no' => 'nullable|integer|min:1',
            'pagination.total_per_page' => 'nullable|integer|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'pagination.total_per_page.max' => 'Maximum items per page is 100 to prevent performance issues.',
            'order.*.by.in' => 'Invalid sort field specified.',
            'order.*.in.in' => 'Sort direction must be either asc or desc.',
        ];
    }
}
