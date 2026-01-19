<?php

declare(strict_types=1);

namespace App\Services\Applications;

use Illuminate\Database\Eloquent\Builder;

class ChannelApplicationFilter
{
    public function applySingleFilters(Builder $query, array $filters): void
    {
        $filters = $this->normalizeDateFilters($filters);

        $this->applySimpleFilters($query, $filters);
        $this->applyDateFilters($query, $filters);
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
            'application_id' => 'channel_application.ca_id',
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

    public function applySubmissionIdFilter(Builder $query, array $filters): void
    {
        if (! empty($filters['submission_id'])) {
            $query->where('channel_application.submission_id', $filters['submission_id']);

            return;
        }
        $query->whereNotNull('channel_application.submission_id');
    }

    private function normalizeDateFilters(array $filters): array
    {
        $dateFields = ['submission_date_from', 'submission_date_to', 'request_date_from', 'request_date_to'];

        foreach ($dateFields as $field) {
            if (! empty($filters[$field])) {
                $suffix = str_contains($field, '_from') ? ' 00:00:00' : ' 23:59:59';
                $filters[$field] .= $suffix;
            }
        }

        return $filters;
    }

    private function applySimpleFilters(Builder $query, array $filters): void
    {
        $simpleFilters = [
            'channel' => 'channel_application.channel',
            'country' => 'channel_application.country',
            'type' => 'channel_application.type',
            'merchantID' => 'channel_application.merchantID',
            'fpx_type' => 'channel_application.fpx_type',
            'application_id' => 'channel_application.ca_id',
        ];

        foreach ($simpleFilters as $filterKey => $dbField) {
            if (! empty($filters[$filterKey])) {
                $query->where($dbField, $filters[$filterKey]);
            }
        }
    }

    private function applyDateFilters(Builder $query, array $filters): void
    {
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

        if (! empty($filters['request_date_from'])) {
            $query->where('request_date', '>=', $filters['request_date_from']);
        }

        if (! empty($filters['request_date_to'])) {
            $query->where('request_date', '<=', $filters['request_date_to']);
        }
    }
}
