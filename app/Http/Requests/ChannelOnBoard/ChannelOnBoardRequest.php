<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ChannelOnBoardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $this->validateCustomFilters();
        $this->validateCustomSortFields();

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

    private function validateCustomFilters()
    {
        $allowedFilters = [
            'submission_id', 'submission_date', 'last_reply_date', 'submission_status',
            'channel', 'country', 'channel_status', 'merchant_id', 'onboard_date',
            'company_type', 'application_id', 'onboard_id', 'parent_mid', 'sla', 'total_reply', 'total_application',
        ];

        $filters = $this->input('filter', []);
        if (! is_array($filters)) {
            throw new HttpResponseException(response()->json([
                'error_code' => 4001,
                'error' => 'Filter must be an array',
            ], 400));
        }
        foreach (array_keys($filters) as $filterKey) {
            if (! in_array($filterKey, $allowedFilters)) {
                throw new HttpResponseException(response()->json([
                    'error_code' => 4001,
                    'error' => "Filter not allowed for column {$filterKey}",
                ], 400));
            }
        }
    }

    private function validateCustomSortFields()
    {
        $allowedSortFields = ['submission_id', 'submission_date', 'last_reply_date', 'submission_status', 'channel', 'country', 'total_application', 'total_reply', 'sla', 'application_id', 'merchant_id', 'channel_status', 'parent_mid', 'onboard_date', 'company_type'];

        $orders = $this->input('order', []);
        if (is_array($orders)) {
            foreach ($orders as $order) {
                if (isset($order['by']) && ! in_array($order['by'], $allowedSortFields)) {
                    throw new HttpResponseException(response()->json([
                        'error_code' => 4002,
                        'error' => "Sort not allowed for column {$order['by']}",
                    ], 400));
                }
                if (isset($order['in']) && ! in_array(strtolower($order['in']), ['asc', 'desc'])) {
                    throw new HttpResponseException(response()->json([
                        'error_code' => 4003,
                        'error' => "Invalid sort direction '{$order['in']}'. Must be 'asc' or 'desc'",
                    ], 400));
                }
            }
        }
    }

    /** @SuppressWarnings(PHPMD.CyclomaticComplexity) */
    public function rules(): array
    {
        return [
            'filter' => 'nullable|array',
            'filter.submission_id' => 'nullable|integer|min:1',
            'filter.submission_date' => 'nullable|array',
            'filter.submission_date.from' => 'nullable|date',
            'filter.submission_date.to' => $this->dateRangeRule('filter.submission_date.from', 'The submission date range must not exceed 1 year.'),
            'filter.last_reply_date' => 'nullable|array',
            'filter.last_reply_date.from' => 'nullable|date',
            'filter.last_reply_date.to' => $this->dateRangeRule('filter.last_reply_date.from', 'The last reply date range must not exceed 1 year.'),
            'filter.submission_status' => 'nullable|array',
            'filter.submission_status.*' => 'string|in:SUBMITTED,PARTIALLY_REPLIED,REPLIED',
            'filter.channel' => 'nullable|string|max:50',
            'filter.country' => 'nullable|string|max:10',
            'filter.channel_status' => 'nullable|string|max:50',
            'filter.merchant_id' => 'nullable|string|max:50',
            'filter.onboard_date' => 'nullable|array',
            'filter.onboard_date.from' => 'nullable|date',
            'filter.onboard_date.to' => $this->dateRangeRule('filter.onboard_date.from', 'The onboard date range must not exceed 1 year.'),
            'filter.onboard_id' => 'nullable|integer|min:1',
            'filter.company_type' => 'nullable|string|max:50',
            'filter.application_id' => 'nullable|integer|min:1',
            'filter.parent_mid' => 'nullable|string|max:50',
            'filter.sla' => 'nullable|array',
            'filter.sla.min' => 'nullable|integer|min:0',
            'filter.sla.max' => $this->rangeRule('filter.sla.min', 'The sla max must be greater than or equal to min.'),
            'filter.total_reply' => 'nullable|array',
            'filter.total_reply.min' => 'nullable|integer|min:0',
            'filter.total_reply.max' => $this->rangeRule('filter.total_reply.min', 'The total_reply max must be greater than or equal to min.'),
            'filter.total_application' => 'nullable|array',
            'filter.total_application.min' => 'nullable|integer|min:0',
            'filter.total_application.max' => $this->rangeRule('filter.total_application.min', 'The total_application max must be greater than or equal to min.'),

            'order' => 'nullable|array',
            'order.*.by' => [
                'nullable',
                'string',
                Rule::in([
                    'submission_id', 'submission_date', 'last_reply_date', 'submission_status', 'channel', 'country', 'total_application', 'total_reply', 'sla', 'application_id', 'merchant_id', 'channel_status', 'parent_mid', 'onboard_date', 'company_type',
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

    private function dateRangeRule(string $fromField, string $failMessage): array
    {
        return [
            'bail',
            'nullable',
            'date',
            'after_or_equal:'.$fromField,
            /** @SuppressWarnings(PHPMD.UnusedFormalParameter) */
            function ($attribute, $value, $fail) use ($fromField, $failMessage) {
                unset($attribute); // appease PHPMD, keeps correct Laravel signature
                $from = $this->input($fromField);
                if (! $from || ! $value) {
                    return;
                }
                try {
                    $fromDate = \Carbon\Carbon::parse($from);
                    $toDate = \Carbon\Carbon::parse($value);
                } catch (\Exception $e) {
                    return;
                }
                if ($toDate->diffInDays($fromDate) > 365) {
                    $fail($failMessage);
                }
            },
        ];
    }

    private function rangeRule(string $minField, string $failMessage): array
    {
        return [
            'bail',
            'nullable',
            'integer',
            'min:0',
            /** @SuppressWarnings(PHPMD.UnusedFormalParameter) */
            function ($attribute, $value, $fail) use ($minField, $failMessage) {
                unset($attribute);
                $min = $this->input($minField);
                if ($min === null || $min === '' || $value === null || $value === '') {
                    return;
                }
                if ((int) $value < (int) $min) {
                    $fail($failMessage);
                }
            },
        ];
    }
}
