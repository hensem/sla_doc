<?php

declare(strict_types=1);

namespace App\Services\Applications;

use App\Models\EForm\ChannelApplicationDetailed;
use App\Models\EForm\ChannelApplicationSubmission;
use App\Services\Applications\EmailService;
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
    private EmailService $emailService;

    public function __construct(ChannelApplicationFilterService $filter, EmailService $emailService)
    {
        $this->filter = $filter;
        $this->emailService = $emailService;
    }

    /**
     * Retrieves bulk application submission data.
     *
     * @param  Request  $request  The HTTP request containing filters and pagination.
     * @return array The formatted response with data and pagination.
     *
     * @throws \Exception If an error occurs during retrieval.
     */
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
        $this->applySorting($query, $request->input('order', []));
    }

    private function applySorting(Builder $query, array $orderList): void
    {
        // Added 'parent_mid' to enable sorting by applications.parent field (requires LEFT JOIN with applications table)
        // Added 'onboard_date' to enable sorting by channel_application.import_date field
        // Added 'company_type' to enable sorting by sys_company_types.company_types_title field (requires LEFT JOIN with sys_company_types table)
        $allowedSortFields = ['submission_date', 'submission_batch', 'last_reply_date', 'submission_status', 'channel', 'onboard_country', 'total_application', 'total_reply', 'sla', 'submission_id', 'application_id', 'merchant_id', 'channel_status', 'parent_mid', 'onboard_date', 'company_type'];
        $hasSort = false;

        if (! empty($orderList) && is_array($orderList)) {
            foreach ($orderList as $order) {
                if ($this->isValidSortOrder($order, $allowedSortFields)) {
                    $this->applySortOrder($query, $order);
                    $hasSort = true;
                    break; // Only apply first valid sort
                }
            }
        }

        if (! $hasSort) {
            $query->orderBy('submission_date', 'desc');
        }
    }

    private function isValidSortOrder(array $order, array $allowedFields): bool
    {
        return ! empty($order['by']) && ! empty($order['in']) && in_array($order['by'], $allowedFields);
    }

    private function hasJoinAlias(Builder $query, string $tableOrAlias): bool
    {
        $builder = $query->getQuery();

        // Base table should be treated as present
        if (isset($builder->from) && strcasecmp($builder->from, $tableOrAlias) === 0) {
            return true;
        }

        foreach ($builder->joins ?? [] as $join) {
            $joinTable = $join->table; // e.g. "applications" or "applications as app"
            if (strcasecmp($joinTable, $tableOrAlias) === 0) {
                return true;
            }

            // Handle "table as alias" or "table alias"
            $parts = preg_split('/\s+as\s+|\s+/i', trim($joinTable));
            if (count($parts) >= 2) {
                $table = $parts[0];
                $alias = $parts[count($parts) - 1];
                if (strcasecmp($table, $tableOrAlias) === 0 || strcasecmp($alias, $tableOrAlias) === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function applySortOrder(Builder $query, array $order): void
    {
        $sortBy = $order['by'];
        $direction = strtolower($order['in']) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'submission_batch') {
            $query->orderBy('submission_id', $direction);
        } elseif ($sortBy === 'onboard_country') {
            $query->orderBy('country', $direction);
        } elseif ($sortBy === 'submission_id') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.ca_id', $direction);

                return;
            }
            // bulk fallback - sort by submission_id directly
            $query->orderBy('submission_id', $direction);
        } elseif ($sortBy === 'application_id') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.eform_appid', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'merchant_id') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.merchantID', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'channel_status') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.ob_status', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'parent_mid') {
            if ($this->hasJoinAlias($query, 'applications')) {
                // parent_mid sorting: Sorts by applications.parent field
                // This requires a LEFT JOIN with appplicationQuery)
                // The parent_mid accessor in ChannelApplicationDetailed model returns applications.parent
                // Join condition: channel_application.merchantID = applications.merchantID
                $query->orderBy('applications.parent', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'onboard_date') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                // onboard_date sorting: Sorts by channel_application.import_date field
                // This corresponds to the onboard_date field in the API response
                $query->orderBy('channel_application.import_date', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'company_type') {
            if ($this->hasJoinAlias($query, 'applications') && $this->hasJoinAlias($query, 'sys_company_types')) {
                // company_type sorting: Sorts by sys_company_types.company_types_title field
                // This requires LEFT JOIN with sys_company_types table (added in buildApplicationQuery)
                // The company_type accessor in ChannelApplicationDetailed model returns applications.companyType.company_types_title
                // Join condition: applications.company_types_id = sys_company_types.company_types_id
                $query->orderBy('sys_company_types.company_types_title', $direction);
            }
            // no fallback - skip sorting if joins not available
        } elseif ($sortBy === 'sla') {
            // SLA Sorting: Use MySQL DATEDIFF to calculate days between last_reply_date and submission_date
            // For bulk endpoint: Direct access to channel_application_submission table fields
            // For single endpoint: Fields available via LEFT JOIN with channel_application_submission
            // DATEDIFF(last_reply_date, submission_date) calculates the same SLA value as the model accessor
            $query->orderByRaw("DATEDIFF(last_reply_date, submission_date) {$direction}");
        } elseif ($sortBy === 'submission_date') {
            $query->orderBy('submission_date', $direction);
        } elseif ($sortBy === 'last_reply_date') {
            $query->orderBy('last_reply_date', $direction);
        } elseif ($sortBy === 'submission_status') {
            $query->orderBy('submission_status', $direction);
        } elseif ($sortBy === 'channel') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.channel', $direction);
            }
            // no fallback - skip sorting if join not available
        } elseif ($sortBy === 'total_application') {
            $query->orderBy('total_application', $direction);
        } elseif ($sortBy === 'total_reply') {
            $query->orderBy('total_reply', $direction);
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
                'submission_batch' => $item->submission_id, // channel_application_submission.submission_id
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null, // channel_application_submission.submission_date
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null, // channel_application_submission.last_reply_date
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla, // calculated from channel_application_submission.submission_date and channel_application_submission.last_reply_date
                'total_reply' => $item->total_reply, // channel_application_submission.total_reply
                'total_application' => $item->total_application, // channel_application_submission.total_application
                'submission_status' => $item->submission_status, // channel_application_submission.submission_status
                'channel' => $item->channel, // channel_application_submission.channel
                'onboard_country' => $item->country, // channel_application_submission.country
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
        $query = $this->buildApplicationQuery();

        $this->filter->applySubmissionIdFilter($query);
        $this->filter->applySingleFilters($query, $request->input('filter', []));
        $this->applySorting($query, $request->input('order', []));

        $paginatedItems = $this->paginateQuery($query, $request);
        $data = $this->transformSingleData($paginatedItems->items());

        return $this->formatPaginatedResponse($paginatedItems, $data);
    }

    private function paginateQuery(Builder $query, Request $request)
    {
        $pagination = $request->input('pagination', []);
        $perPage = max(1, min((int) ($pagination['total_per_page'] ?? self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE));
        $currentPage = $pagination['page_no'] ?? self::DEFAULT_CURRENT_PAGE;

        return $query->paginate($perPage, ['*'], 'page', $currentPage);
    }

    private function formatPaginatedResponse($paginatedItems, $data): array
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

    private function buildApplicationQuery(): Builder
    {
        return ChannelApplicationDetailed::query()->withDetailedRelations()
            ->leftJoin('channel_application_submission', 'channel_application.submission_id', '=', 'channel_application_submission.submission_id')
            // LEFT JOIN with applications table to enable sorting by parent_mid (applications.parent field)
            // Required for parent_mid sorting functionality in getChannelApplicationList endpoint
            ->leftJoin('applications', 'channel_application.merchantID', '=', 'applications.merchantID')
            // LEFT JOIN with sys_company_types table to enable sorting by company_type (sys_company_types.company_types_title field)
            // Required for company_type sorting functionality in getChannelApplicationList endpoint
            ->leftJoin('sys_company_types', 'applications.company_types_id', '=', 'sys_company_types.company_types_id')
            ->select('channel_application.*');
    }

    private function transformSingleData(array $items): \Illuminate\Support\Collection
    {
        return collect($items)->map(function ($item) {
            $sla = $item->sla;

            return [
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null, // channel_application_submission.submission_date (via join)
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null, // channel_application_submission.last_reply_date (via join)
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla, // calculated from channel_application_submission.submission_date and channel_application_submission.last_reply_date (via model accessor)
                'submission_batch' => $item->submission_id, // channel_application.submission_id
                'application_id' => $item->eform_appid, // channel_application.eform_appid
                'channel_status' => $item->ob_status, // channel_application.ob_status
                'parent_mid' => $item->parent_mid, // applications.parent (via relationship)
                'merchant_id' => $item->merchantID, // channel_application.merchantID
                'channel' => $item->channel, // channel_application.channel
                'onboard_id' => null, // hardcoded null
                'onboard_date' => $item->import_date ? $item->import_date->format('Y-m-d H:i:s') : null, // channel_application.import_date
                'onboard_country' => $item->country, // channel_application.country
                'company_type' => $item->company_type, // company_types.company_types_title (via relationship)
            ];
        });
    }

    /**
     * Send urgent reminder email for a submission batch
     *
     * @param  string  $submission_batch  The submission batch identifier.
     * @return array The response with success or error message.
     *
     * @throws \Exception If an error occurs during processing.
     */
    public function sendUrgentReminder(string $submission_batch): array
    {
        try {
            $submissionBatch = $submission_batch;
            
            if (!$submissionBatch) {
                return [
                    'code' => 400,
                    'message' => 'submission_batch parameter is required',
                ];
            }

            // Fetch the record from channel_application_submission
            $submission = ChannelApplicationSubmission::where('submission_id', $submissionBatch)->first();
            
            if (!$submission) {
                return [
                    'code' => 404,
                    'message' => 'No application found',
                ];
            }

            // Check if total_application is 0
            if ($submission->total_application == 0) {
                return [
                    'code' => 200,
                    'message' => 'No application found',
                ];
            }

            // Calculate SLA
            $sla = $this->calculateSla($submission);

            // Send email
            $emailResult = $this->emailService->sendUrgentReminderEmail($submissionBatch, $sla, $submission->channel);

            if ($emailResult['success']) {
                return [
                    'code' => 200,
                    'message' => $emailResult['message'],
                    'submission_batch' => $submissionBatch,
                    'sla' => $sla,
                    'channel' => $submission->channel,
                    'recipients' => $emailResult['recipients']
                ];
            } else {
                return [
                    'code' => 400,
                    'message' => $emailResult['message'],
                ];
            }
        } catch (\Exception $e) {
            \Log::error('Error in sendUrgentReminder', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'submission_batch' => $submission_batch,
            ]);
            throw $e;
        }
    }

    /**
     * Calculate SLA value in days
     *
     * @param ChannelApplicationSubmission $submission The submission record
     * @return int The SLA value in days
     */
    private function calculateSla(ChannelApplicationSubmission $submission): int
    {
        if ($submission->last_reply_date) {
            // If last_reply_date is not null, calculate difference between last_reply_date and submission_date
            return (int) floor($submission->submission_date->diffInDays($submission->last_reply_date, false));
        } else {
            // If last_reply_date is null, calculate difference between today and submission_date
            return (int) floor($submission->submission_date->diffInDays(Carbon::now(), false));
        }
    }
}