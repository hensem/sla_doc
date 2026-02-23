<?php

declare(strict_types=1);

namespace App\Services\Applications;

use Illuminate\Database\Eloquent\Builder;

class ChannelApplicationFilterService
{
    public function applySingleFilters(Builder $query, array $filters): void
    {
        $this->applySimpleFilters($query, $filters);
        $this->applyDateRangeFilters($query, $filters);
    }

    public function applyBulkFilters(Builder $query, array $filters): void
    {
        // Modify date filters to include full day ranges
        if (! empty($filters['submission_date_from'])) {
            $filters['submission_date_from'] .= ' 00:00:00';
        }
        if (! empty($filters['submission_date_to'])) {
            $filters['submission_date_to'] .= ' 23:59:59';
        }

        // Direct fields on ChannelApplication - prefix with table name to avoid ambiguity
        $simpleFilters = [
            'channel' => 'channel_application.channel',
            'country' => 'channel_application.country',
            'application_id' => 'channel_application.eform_appid',
        ];

        foreach ($simpleFilters as $filterKey => $dbField) {
            if (! empty($filters[$filterKey])) {
                $query->where($dbField, $filters[$filterKey]);
            }
        }

        // Filters on submission relationship
        if (! empty($filters['submission_status'])) {
            $query->whereHas('submission', function ($q) use ($filters) {
                $q->where('submission_status', $filters['submission_status']);
            });
        }

        if (! empty($filters['submission_date_from'])) {
            $query->whereHas('submission', function ($q) use ($filters) {
                $q->where('submission_date', '>=', $filters['submission_date_from']);
            });
        }

        if (! empty($filters['submission_date_to'])) {
            $query->whereHas('submission', function ($q) use ($filters) {
                $q->where('submission_date', '<=', $filters['submission_date_to']);
            });
        }
    }

    public function applySubmissionIdFilter(Builder $query): void
    {
        $query->whereNotNull('channel_application.submission_id');
    }

    private function applySimpleFilters(Builder $query, array $filters): void
    {
        // onboard_id in this endpoint response is currently hardcoded to null.
        // Preserve that behavior in filtering: any non-null onboard_id filter yields no matches.
        if (array_key_exists('onboard_id', $filters) && $filters['onboard_id'] !== null && $filters['onboard_id'] !== '') {
            $query->whereRaw('1 = 0');
        }

        // Filter on direct fields
        $directFilters = [
            'channel' => 'channel_application.channel',
            'country' => 'channel_application.country',
            'onboard_country' => 'channel_application.country',
            'channel_status' => 'channel_application.ob_status',
            'merchant_id' => 'channel_application.merchantID',
            'submission_batch' => 'channel_application.submission_id',
            'submission_id' => 'channel_application.submission_id',
            'parent_mid' => 'applications.parent',
            'company_type' => 'sys_company_types.company_types_title',
            'application_id' => 'channel_application.eform_appid',
        ];

        foreach ($directFilters as $filterKey => $dbField) {
            if (! empty($filters[$filterKey])) {
                $query->where($dbField, $filters[$filterKey]);
            }
        }
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    private function applyDateRangeFilters(Builder $query, array $filters): void
    {
        // Handle submission_date and last_reply_date range filters
        $hasSubmissionFilters = (! empty($filters['submission_date']) && is_array($filters['submission_date']))
            || (! empty($filters['last_reply_date']) && is_array($filters['last_reply_date']));

        if ($hasSubmissionFilters) {
            $query->whereHas('submission', function ($q) use ($filters) {
                if (! empty($filters['submission_date']) && is_array($filters['submission_date'])) {
                    if (! empty($filters['submission_date']['from'])) {
                        $q->where('submission_date', '>=', $filters['submission_date']['from'].' 00:00:00');
                    }
                    if (! empty($filters['submission_date']['to'])) {
                        $q->where('submission_date', '<=', $filters['submission_date']['to'].' 23:59:59');
                    }
                }

                if (! empty($filters['last_reply_date']) && is_array($filters['last_reply_date'])) {
                    if (! empty($filters['last_reply_date']['from'])) {
                        $q->where('last_reply_date', '>=', $filters['last_reply_date']['from'].' 00:00:00');
                    }
                    if (! empty($filters['last_reply_date']['to'])) {
                        $q->where('last_reply_date', '<=', $filters['last_reply_date']['to'].' 23:59:59');
                    }
                }
            });
        }

        // Handle onboard_date range filter
        if (! empty($filters['onboard_date']) && is_array($filters['onboard_date'])) {
            if (! empty($filters['onboard_date']['from'])) {
                $query->where('channel_application.import_date', '>=', $filters['onboard_date']['from'].' 00:00:00');
            }
            if (! empty($filters['onboard_date']['to'])) {
                $query->where('channel_application.import_date', '<=', $filters['onboard_date']['to'].' 23:59:59');
            }
        }

        // Handle SLA range filter
        // SLA = DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date)
        if (! empty($filters['sla']) && is_array($filters['sla'])) {
            $query->whereHas('submission', function ($q) use ($filters) {
                if (array_key_exists('min', $filters['sla']) && $filters['sla']['min'] !== '' && $filters['sla']['min'] !== null) {
                    $q->whereRaw('DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date) >= ?', [(int) $filters['sla']['min']]);
                }
                if (array_key_exists('max', $filters['sla']) && $filters['sla']['max'] !== '' && $filters['sla']['max'] !== null) {
                    $q->whereRaw('DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date) <= ?', [(int) $filters['sla']['max']]);
                }
            });
        }
    }
}
