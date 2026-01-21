<?php

declare(strict_types=1);

namespace App\Services\Applications;

use App\Models\EForm\ChannelApplicationDetailed;
use App\Models\EForm\ChannelApplicationSubmission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.UnusedPrivateMethod)
 */
class ChannelOnBoardService
{
    const DEFAULT_PER_PAGE = 15;

    const DEFAULT_CURRENT_PAGE = 1;

    const MAX_PER_PAGE = 100;

    private ChannelApplicationFilterService $filter;

    public function __construct(ChannelApplicationFilterService $filter)
    {
        $this->filter = $filter;
    }

    public function getBulkApplicationSubmission(Request $request): array
    {
        try {
            $query = $this->buildBulkQuery();
            $this->applyBulkFilters($query, $request);

            $this->applyBulkSortingFromRequest($query, $request);
            $paginatedItems = $this->paginateBulkQuery($query, $request);
            $data = $this->transformBulkSubmissionData($paginatedItems->items());

            return $this->formatBulkResponse($paginatedItems, $data);
        } catch (\Exception $e) {
            \Log::error('Error in getBulkApplicationSubmission', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_keys' => array_keys($request->all()),
                'pagination' => $request->input('pagination'),
            ]);
            throw $e;
        }
    }

    private function buildBulkQuery(): Builder
    {
        return ChannelApplicationSubmission::query();
    }

    private function applyBulkFilters(Builder $query, Request $request): void
    {
        $filters = $request->input('filter', []);
        $allowedFilters = ['channel', 'onboard_country', 'submission_status', 'submission_date', 'submission_batch', 'last_reply_date'];

        foreach ($filters as $field => $value) {
            if (! in_array($field, $allowedFilters) || $value === null || $value === '') {
                continue;
            }

            $this->applyFilter($query, $field, $value);
        }
    }

    private function applyFilter(Builder $query, string $field, $value): void
    {
        if ($field === 'onboard_country') {
            $query->where('country', $value);
        } elseif ($field === 'submission_batch') {
            $query->where('submission_id', $value);
        } elseif ($field === 'submission_date' && is_array($value)) {
            $this->applyDateFilter($query, 'submission_date', $value);
        } elseif ($field === 'last_reply_date' && is_array($value)) {
            $this->applyDateFilter($query, 'last_reply_date', $value);
        } elseif (! is_array($value)) {
            $query->where($field, $value);
        }
    }

    private function applyDateFilter(Builder $query, string $field, array $value): void
    {
        if (! empty($value['from'])) {
            $query->where($field, '>=', Carbon::parse($value['from'])->startOfDay());
        }
        if (! empty($value['to'])) {
            $query->where($field, '<=', Carbon::parse($value['to'])->endOfDay());
        }
    }

    private function applyBulkSortingFromRequest(Builder $query, Request $request): void
    {
        $allowedSortFields = ['submission_date', 'submission_batch', 'last_reply_date', 'submission_status', 'channel'];
        $orderList = $request->input('order', []);
        $hasSort = false;

        if (! empty($orderList) && is_array($orderList)) {
            foreach ($orderList as $order) {
                if (! empty($order['by']) && ! empty($order['in']) && in_array($order['by'], $allowedSortFields)) {
                    $this->applySortOrder($query, $order, $hasSort);
                }
            }
        }

        if (! $hasSort) {
            $query->orderBy('submission_date', 'desc');
        }
    }

    private function applySortOrder(Builder $query, array $order, bool &$hasSort): void
    {
        $sortBy = $order['by'];
        $direction = strtolower($order['in']) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'submission_batch') {
            $query->orderBy('submission_id', $direction);
            $hasSort = true;
        } elseif (in_array($sortBy, ['submission_date', 'last_reply_date', 'submission_status', 'channel'])) {
            // Use orderByRaw to handle NULL values properly - NULLs should appear last
            $query->orderByRaw("{$sortBy} IS NULL ASC, {$sortBy} {$direction}");
            $hasSort = true;
        }
    }

    private function paginateBulkQuery(Builder $query, Request $request)
    {
        $pagination = $request->input('pagination', []);
        $perPage = max(1, min((int) ($pagination['total_per_page'] ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE));
        $currentPage = $pagination['page_no'] ?? self::DEFAULT_CURRENT_PAGE;

        return $query->paginate($perPage, ['*'], 'page', $currentPage);
    }

    private function transformBulkSubmissionData($items)
    {
        return collect($items)->map(function ($item) {
            $sla = null;
            if ($item->submission_date && $item->last_reply_date) {
                $sla = (int) floor($item->submission_date->diffInDays($item->last_reply_date, false));
            }

            return [
                'submission_batch' => $item->submission_id,
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => $sla,
                'total_reply' => $item->total_reply,
                'total_application' => $item->total_application,
                'submission_status' => $item->submission_status,
                'channel' => $item->channel,
                'onboard_country' => $item->country,
            ];
        });
    }

    private function formatBulkResponse($paginatedItems, $data): array
    {
        return [
            'data' => $data,
            'pagination' => [
                'total' => $paginatedItems->total(),
                'per_page' => $paginatedItems->perPage(),
                'current_page' => $paginatedItems->currentPage(),
                'last_page' => $paginatedItems->lastPage(),
                'from' => $paginatedItems->firstItem(),
                'to' => $paginatedItems->lastItem(),
            ],
        ];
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
        } elseif ($type === 'single') {
            $this->filter->applySubmissionIdFilter($query);
            $this->filter->applySingleFilters($query, $request->input('filter', []));
        }

        // Get all records first
        $allItems = $query->get();
        // The user expects all records (21) and the primary key is ca_id, not submission_id.
        // So, we should not deduplicate by submission_id.
        $processItems = $allItems;

        // Apply sorting to all items
        $order = $request->input('order', []);
        $this->applySortingToCollection($processItems, $order);

        // Paginate the sorted items
        $pagination = $request->input('pagination', []);
        $perPage = max(1, min((int) ($pagination['total_per_page'] ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE));
        $currentPage = $pagination['page_no'] ?? self::DEFAULT_CURRENT_PAGE;

        $paginatedItems = $processItems->forPage($currentPage, $perPage);

        $data = $type === 'bulk'
            ? $this->transformBulkData($paginatedItems->values()->all())
            : $this->transformSingleData($paginatedItems->values()->all());

        // Calculate pagination info
        $total = $processItems->count();
        $lastPage = (int) ceil($total / $perPage);

        return [
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => $paginatedItems->isNotEmpty() ? (($currentPage - 1) * $perPage) + 1 : null,
                'to' => $paginatedItems->isNotEmpty() ? (($currentPage - 1) * $perPage) + $paginatedItems->count() : null,
            ],
        ];
    }

    private function buildApplicationQuery(): Builder
    {
        return ChannelApplicationDetailed::query()->withDetailedRelations();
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
                'application_id' => $item->eform_appid,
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

    private function applySortingToCollection(\Illuminate\Support\Collection $collection, array $order): void
    {
        if (empty($order) || ! is_array($order)) {
            // Default sort by submission_date desc
            $sorted = $collection->sortByDesc(function ($item) {
                return $item->submission_date ? $item->submission_date->timestamp : 0;
            });
            $collection->splice(0, $collection->count(), $sorted->values());

            return;
        }

        $orderItem = $order[0]; // Only use first sort order
        $sortBy = $orderItem['by'] ?? 'submission_date';
        $isAsc = strtolower($orderItem['in'] ?? 'desc') === 'asc';

        $sortFunctions = [
            'submission_batch' => fn ($item) => (int) ($item->submission_id ?? 0),
            'submission_date' => fn ($item) => $item->submission_date ? $item->submission_date->timestamp : 0,
        ];

        if (isset($sortFunctions[$sortBy])) {
            $sorted = $isAsc
                ? $collection->sortBy($sortFunctions[$sortBy])
                : $collection->sortByDesc($sortFunctions[$sortBy]);
            $collection->splice(0, $collection->count(), $sorted->values());
        }
    }

    private function transformSingleData(array $items): \Illuminate\Support\Collection
    {
        return collect($items)->map(function ($item) {
            return [
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => $item->sla,
                'submission_batch' => $item->submission_id,
                'application_id' => $item->eform_appid,
                'channel_status' => $item->ob_status,
                'parent_mid' => $item->parent_mid,
                'merchant_id' => $item->merchantID,
                'channel' => $item->channel,
                'onboard_id' => null,
                'onboard_date' => $item->import_date ? $item->import_date->format('Y-m-d H:i:s') : null,
                'onboard_country' => $item->country,
                'company_type' => $item->company_type,
            ];
        });
    }
}
