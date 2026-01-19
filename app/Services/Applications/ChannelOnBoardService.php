<?php

declare(strict_types=1);

namespace App\Services\Applications;

use App\Models\EForm\ChannelApplicationDetailed;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ChannelOnBoardService
{
    const DEFAULT_PER_PAGE = 15;

    const DEFAULT_CURRENT_PAGE = 1;

    const MAX_PER_PAGE = 100;

    private ChannelApplicationFilter $filter;

    public function __construct(ChannelApplicationFilter $filter)
    {
        $this->filter = $filter;
    }

    public function getBulkApplicationSubmission(Request $request): array
    {
        return $this->getApplicationData($request, 'bulk');
    }

    public function getChannelApplicationList(Request $request): array
    {
        return $this->getApplicationData($request, 'single');
    }

    private function getApplicationData(Request $request, string $type): array
    {
        $query = $this->buildApplicationQuery();

        if ($type === 'bulk') {
            $this->filter->applyBulkFilters($query, $request->input('filters', []));
            $this->applyBulkSorting($query, $request->input('sorting', []));
        } elseif ($type === 'single') {
            $this->filter->applySubmissionIdFilter($query, $request->input('filters', []));
            $this->filter->applySingleFilters($query, $request->input('filters', []));
            $this->applySingleSorting($query, $request->input('sorting', []));
        }

        $pagination = $request->input('pagination', []);
        $results = $this->paginateResults($query, $pagination);

        $data = $type === 'bulk'
            ? $this->transformBulkData($results->items())
            : $this->transformSingleData($results->items());

        return [
            'data' => $data,
            'pagination' => $this->formatPagination($results),
        ];
    }

    private function buildApplicationQuery(): Builder
    {
        return ChannelApplicationDetailed::query()->withDetailedRelations();
    }

    private function applyBulkSorting(Builder $query, array $sorting): void
    {
        $allowedFields = [
            'submission_id', 'channel', 'country', 'submission_date', 'last_reply_date',
            'submission_status', 'created_at', 'updated_at', 'merchant_id',
        ];

        $sortBy = $sorting['sort_by'] ?? 'submission_date';
        $direction = strtolower($sorting['sort_direction'] ?? 'desc');

        if (! in_array($direction, ['asc', 'desc'])) {
            $direction = 'desc';
        }

        if (! in_array($sortBy, $allowedFields)) {
            $sortBy = 'submission_date';
        }

        // Handle sorting for ChannelApplicationDetailed fields
        $submissionSortFields = [
            'submission_id' => 'channel_application_submission.submission_id',
            'submission_date' => 'channel_application_submission.submission_date',
            'last_reply_date' => 'channel_application_submission.last_reply_date',
            'submission_status' => 'channel_application_submission.submission_status',
        ];

        $doDefaultOrder = true;
        if (isset($submissionSortFields[$sortBy])) {
            $column = $submissionSortFields[$sortBy];
            $query->leftJoin('channel_application_submission', 'channel_application.submission_id', '=', 'channel_application_submission.submission_id')
                ->orderByRaw("{$column} IS NULL ASC, {$column} {$direction}")
                ->select('channel_application.*');
            $doDefaultOrder = false;
        } elseif ($sortBy === 'merchant_id') {
            $query->orderBy('merchantID', $direction);
            $doDefaultOrder = false;
        }
        if ($doDefaultOrder) {
            $query->orderBy($sortBy, $direction);
        }
    }

    private function paginateResults(Builder|\Illuminate\Database\Query\Builder $query, array $pagination): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $perPage = max(1, min((int) ($pagination['per_page'] ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE));
        $currentPage = $pagination['page'] ?? self::DEFAULT_CURRENT_PAGE;

        return $query->paginate($perPage, ['*'], 'page', $currentPage);
    }

    private function transformBulkData(array $items): \Illuminate\Support\Collection
    {
        return collect($items)->map(function ($item) {
            return [
                'submission_id' => $item->submission_id,
                'channel' => $item->channel,
                'country' => $item->country,
                'type' => $item->type,
                'merchantID' => $item->merchantID,
                'fpx_type' => $item->fpx_type,
                'application_id' => $item->ca_id,
                'submission_status' => $item->submission_status,
                'submission_date' => $item->submission_date ? Carbon::parse($item->submission_date)->format('Y-m-d H:i:s') : null,
                'request_date' => $item->request_date ? Carbon::parse($item->request_date)->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? Carbon::parse($item->last_reply_date)->format('Y-m-d H:i:s') : null,
                'submission_batch' => $item->submission_batch,
                'channel_status' => $item->ob_status,
                'parent_mid' => $item->parent_mid,
                'onboard_date' => $item->import_date ? Carbon::parse($item->import_date)->format('Y-m-d H:i:s') : null,
                'onboard_country' => $item->country,
                'company_type' => $item->company_type,
                'updated_at' => $item->updated_at ? Carbon::parse($item->updated_at)->format('Y-m-d H:i:s') : null,
            ];
        });
    }

    private function formatPagination(\Illuminate\Contracts\Pagination\LengthAwarePaginator $submissions): array
    {
        return [
            'total' => $submissions->total(),
            'per_page' => $submissions->perPage(),
            'current_page' => $submissions->currentPage(),
            'last_page' => $submissions->lastPage(),
            'from' => $submissions->firstItem(),
            'to' => $submissions->lastItem(),
        ];
    }

    private function applySingleSorting($query, array $sorting): void
    {
        $allowedFields = [
            'submission_date', 'last_reply_date', 'submission_batch',
            'application_id', 'channel_status', 'parent_mid', 'merchant_id',
            'channel', 'onboard_date', 'onboard_country', 'company_type',
            'request_date',
        ];

        $sortBy = $sorting['sort_by'] ?? 'submission_date';
        $direction = strtolower($sorting['sort_direction'] ?? 'desc');

        if (! in_array($direction, ['asc', 'desc'])) {
            $direction = 'desc';
        }

        if (! in_array($sortBy, $allowedFields)) {
            $sortBy = 'submission_date';
        }

        $sortHandlers = [
            'submission_date' => function ($query, $direction) {
                $query->leftJoin('channel_application_submission', 'channel_application.submission_id', '=', 'channel_application_submission.submission_id')
                    ->orderByRaw('channel_application_submission.submission_date IS NULL ASC, channel_application_submission.submission_date '.$direction)
                    ->select('channel_application.*');
            },
            'last_reply_date' => function ($query, $direction) {
                $query->leftJoin('channel_application_submission', 'channel_application.submission_id', '=', 'channel_application_submission.submission_id')
                    ->orderByRaw('channel_application_submission.last_reply_date IS NULL ASC, channel_application_submission.last_reply_date '.$direction)
                    ->select('channel_application.*');
            },
            'submission_batch' => function ($query, $direction) {
                $query->leftJoin('channel_application_submission', 'channel_application.submission_id', '=', 'channel_application_submission.submission_id')
                    ->orderByRaw('JSON_EXTRACT(channel_application_submission.submission_app_data, "$.batch_number") IS NULL ASC, JSON_EXTRACT(channel_application_submission.submission_app_data, "$.batch_number") '.$direction)
                    ->select('channel_application.*');
            },
            'application_id' => function ($query, $direction) {
                $query->orderBy('ca_id', $direction);
            },
            'channel_status' => function ($query, $direction) {
                $query->orderBy('ob_status', $direction);
            },
            'parent_mid' => function ($query, $direction) {
                $query->leftJoin('applications', 'channel_application.merchantID', '=', 'applications.merchantID')
                    ->orderByRaw('applications.parent IS NULL ASC, applications.parent '.$direction)
                    ->select('channel_application.*');
            },
            'merchant_id' => function ($query, $direction) {
                $query->orderBy('merchantID', $direction);
            },
            'onboard_date' => function ($query, $direction) {
                $query->orderBy('import_date', $direction);
            },
            'onboard_country' => function ($query, $direction) {
                $query->orderBy('country', $direction);
            },
            'company_type' => function ($query, $direction) {
                $query->leftJoin('applications', 'channel_application.merchantID', '=', 'applications.merchantID')
                    ->leftJoin('sys_company_types', 'applications.company_types_id', '=', 'sys_company_types.company_types_id')
                    ->orderByRaw('sys_company_types.company_types_title IS NULL ASC, sys_company_types.company_types_title '.$direction)
                    ->select('channel_application.*');
            },
            'request_date' => function ($query, $direction) {
                $query->orderBy('request_date', $direction);
            },
            'channel' => function ($query, $direction) {
                $query->orderBy('channel', $direction);
            },
        ];

        $handler = $sortHandlers[$sortBy] ?? function ($query, $direction) use ($sortBy) {
            $query->orderBy($sortBy, $direction);
        };

        $handler($query, $direction);
    }

    private function transformSingleData(array $items): \Illuminate\Support\Collection
    {
        return collect($items)->map(function ($item) {
            return [
                'submission_id' => $item->submission_id,
                'channel' => $item->channel,
                'country' => $item->country,
                'type' => $item->type,
                'merchantID' => $item->merchantID,
                'fpx_type' => $item->fpx_type,
                'application_id' => $item->ca_id,
                'submission_status' => $item->submission_status,
                'submission_date' => $item->submission_date ? Carbon::parse($item->submission_date)->format('Y-m-d H:i:s') : null,
                'request_date' => $item->request_date ? Carbon::parse($item->request_date)->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? Carbon::parse($item->last_reply_date)->format('Y-m-d H:i:s') : null,
                'submission_batch' => $item->submission_batch,
                'channel_status' => $item->ob_status,
                'parent_mid' => $item->parent_mid,
                'merchant_id' => $item->merchantID,
                'onboard_date' => $item->import_date ? Carbon::parse($item->import_date)->format('Y-m-d H:i:s') : null,
                'onboard_country' => $item->country,
                'company_type' => $item->company_type,
            ];
        });
    }
}
