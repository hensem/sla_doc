<?php

declare(strict_types=1);

namespace App\Services\Applications;

use App\Models\EForm\ChannelApplicationDetailed;
use App\Models\EForm\ChannelApplicationSubmission;
use App\Models\EForm\ChannelReminder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use PHPOnCouch\CouchClient;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.TooManyMethods)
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
        $allowedFilters = ['channel', 'country', 'submission_status', 'submission_date', 'submission_id', 'last_reply_date', 'sla', 'total_reply', 'total_application'];

        foreach ($filters as $field => $value) {
            if (! in_array($field, $allowedFilters) || $value === null || $value === '') {
                continue;
            }

            $this->applyFilter($query, $field, $value);
        }
    }

    private function applyFilter(Builder $query, string $field, $value): void
    {
        if ($field === 'submission_status' && is_array($value)) {
            $query->whereIn($field, $value);
        } elseif ($field === 'submission_date' && is_array($value)) {
            $this->applyDateFilter($query, 'submission_date', $value);
        } elseif ($field === 'last_reply_date' && is_array($value)) {
            $this->applyDateFilter($query, 'last_reply_date', $value);
        } elseif ($field === 'sla' && is_array($value)) {
            $this->applySlaFilter($query, $value);
        } elseif ($field === 'total_reply' && is_array($value)) {
            $this->applyTotalReplyFilter($query, $value);
        } elseif ($field === 'total_application' && is_array($value)) {
            $this->applyTotalApplicationFilter($query, $value);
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

    private function applySlaFilter(Builder $query, array $value): void
    {
        // SLA = DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date)
        if (isset($value['min']) && is_numeric($value['min'])) {
            $query->whereRaw('DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date) >= ?', [(int) $value['min']]);
        }
        if (isset($value['max']) && is_numeric($value['max'])) {
            $query->whereRaw('DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date) <= ?', [(int) $value['max']]);
        }
    }

    private function applyTotalReplyFilter(Builder $query, array $value): void
    {
        if (isset($value['min']) && is_numeric($value['min'])) {
            $query->where('total_reply', '>=', (int) $value['min']);
        }
        if (isset($value['max']) && is_numeric($value['max'])) {
            $query->where('total_reply', '<=', (int) $value['max']);
        }
    }

    private function applyTotalApplicationFilter(Builder $query, array $value): void
    {
        if (isset($value['min']) && is_numeric($value['min'])) {
            $query->where('total_application', '>=', (int) $value['min']);
        }
        if (isset($value['max']) && is_numeric($value['max'])) {
            $query->where('total_application', '<=', (int) $value['max']);
        }
    }

    private function applyBulkSortingFromRequest(Builder $query, Request $request): void
    {
        $order = $request->input('order');

        if (empty($order)) {
            return;
        }

        // Reject array format - only accept object format
        if (is_array($order) && isset($order[0])) {
            throw new InvalidArgumentException('Order parameter must be an object, not an array. Only single column sorting is supported.');
        }

        // Accept object format with 'by' key
        if (is_array($order) && isset($order['by'])) {
            $this->applySorting($query, [$order]);
        }
    }

    private function applySorting(Builder $query, array $orderList): void
    {
        // Added 'parent_mid' to enable sorting by applications.parent field (requires LEFT JOIN with applications table)
        // Added 'onboard_date' to enable sorting by channel_application.import_date field
        // Added 'company_type' to enable sorting by sys_company_types.company_types_title field (requires LEFT JOIN with sys_company_types table)
        $allowedSortFields = ['submission_date', 'submission_id', 'last_reply_date', 'submission_status', 'channel', 'country', 'total_application', 'total_reply', 'sla', 'application_id', 'merchant_id', 'channel_status', 'parent_mid', 'onboard_date', 'company_type'];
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

        if ($sortBy === 'country') {
            $query->orderBy('country', $direction);
        } elseif ($sortBy === 'submission_id') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.submission_id', $direction);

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
            // SLA Sorting: Use MySQL CASE to handle null last_reply_date
            // When last_reply_date is null, use CURDATE() instead
            // DATEDIFF calculates the same SLA value as the model accessor
            $query->orderByRaw("DATEDIFF(COALESCE(last_reply_date, CURDATE()), submission_date) {$direction}");
        } elseif ($sortBy === 'submission_date') {
            $query->orderBy('submission_date', $direction);
        } elseif ($sortBy === 'last_reply_date') {
            $query->orderBy('last_reply_date', $direction);
        } elseif ($sortBy === 'submission_status') {
            $query->orderBy('submission_status', $direction);
        } elseif ($sortBy === 'channel') {
            if ($this->hasJoinAlias($query, 'channel_application')) {
                $query->orderBy('channel_application.channel', $direction);

                return;
            }
            // fallback for bulk query - sort by channel column directly
            $query->orderBy('channel', $direction);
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
            if ($item->submission_date) {
                if ($item->last_reply_date) {
                    $sla = (int) floor($item->submission_date->diffInDays($item->last_reply_date, false));
                } else {
                    $sla = (int) floor($item->submission_date->diffInDays(now(), false));
                }
            }

            return [
                'submission_id' => (string) $item->submission_id,
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla,
                'total_reply' => $item->total_reply,
                'total_application' => $item->total_application,
                'submission_status' => $item->submission_status,
                'channel' => $item->channel,
                'country' => $item->country,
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

        $order = $request->input('order');

        if (! empty($order)) {
            // Reject array format - only accept object format
            if (is_array($order) && isset($order[0])) {
                throw new InvalidArgumentException('Order parameter must be an object, not an array. Only single column sorting is supported.');
            }

            // Accept object format with 'by' key
            if (is_array($order) && isset($order['by'])) {
                $this->applySorting($query, [$order]);
            }
        }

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
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla,
                'submission_id' => (string) $item->submission_id,
                'application_id' => $item->eform_appid,
                'channel_status' => $item->ob_status,
                'parent_mid' => $item->parent_mid,
                'merchant_id' => $item->merchantID,
                'channel' => $item->channel,
                'onboard_id' => null,
                'onboard_date' => $item->import_date ? $item->import_date->format('Y-m-d H:i:s') : null,
                'country' => $item->country,
                'company_type' => $item->company_type,
            ];
        });
    }

    /**
     * Send urgent reminder email for a submission batch
     *
     * @param  string  $submissionBatch  The submission batch identifier.
     * @return array The response with success or error message.
     *
     * @throws \Exception If an error occurs during processing.
     */
    public function sendUrgentReminder(string $submissionBatch): array
    {
        try {
            if (trim($submissionBatch) === '') {
                return [
                    'code' => 400,
                    'message' => 'submission_id parameter is required',
                ];
            }

            // Fetch the record from channel_application_submission
            $submission = ChannelApplicationSubmission::where('submission_id', $submissionBatch)->first();

            if (! $submission) {
                return [
                    'code' => 404,
                    // make it obvious which ID was missing
                    'message' => "No submission found for submission_id {$submissionBatch}",
                ];
            }

            // Check if total_application is 0
            if ($submission->total_application == 0) {
                return [
                    'code' => 404,
                    'message' => "No application found for submission_id {$submissionBatch}",
                ];
            }

            // Calculate SLA
            $sla = $this->calculateSla($submission);

            // Send email
            $emailResult = $this->sendUrgentReminderEmail($submissionBatch, $sla, $submission->channel);

            if (! $emailResult['success']) {
                return [
                    'code' => 400,
                    'message' => $emailResult['message'],
                ];
            }

            return [
                'code' => 200,
                'message' => $emailResult['message'],
                'submission_id' => $submissionBatch,
                'channel' => $submission->channel,
                'recipients' => $emailResult['recipients'],
            ];
        } catch (\Exception $e) {
            \Log::error('Error in sendUrgentReminder', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'submission_batch' => $submissionBatch,
            ]);
            throw $e;
        }
    }

    /**
     * Calculate SLA value in days
     *
     * @param  ChannelApplicationSubmission  $submission  The submission record
     * @return int The SLA value in days
     */
    private function calculateSla(ChannelApplicationSubmission $submission): int
    {
        if (! $submission->submission_date) {
            return 0;
        }

        if (! $submission->last_reply_date) {
            // If last_reply_date is null, calculate difference between today and submission_date
            return max(0, (int) floor($submission->submission_date->diffInDays(Carbon::now(), false)));
        }

        // If last_reply_date is not null, calculate difference between last_reply_date and submission_date
        return (int) floor(abs($submission->submission_date->diffInDays($submission->last_reply_date, false)));
    }

    /**
     * Send urgent reminder email
     *
     * @param  string  $submissionId  The submission batch ID
     * @param  int  $sla  The SLA value in days
     * @param  string  $channel  The channel name
     * @return array Result with success/error status
     */
    private function sendUrgentReminderEmail(string $submissionId, int $sla, string $channel): array
    {
        try {
            return $this->sendUrgentReminderEmailInternal($submissionId, $sla, $channel);
        } catch (\Exception $e) {
            Log::error('Failed to send urgent reminder email', [
                'submission_id' => $submissionId,
                'sla' => $sla,
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send email.',
            ];
        }
    }

    private function sendUrgentReminderEmailInternal(string $submissionId, int $sla, string $channel): array
    {
        $emailContext = $this->resolveEmailRecipients($channel);
        if (! $emailContext['success']) {
            return $emailContext;
        }

        $originalEmails = $emailContext['emails'];
        $toEmails = $this->resolveTargetEmails($originalEmails);
        $channelReminder = $this->getActiveManualReminder($channel);
        $templateContent = $this->buildFinalTemplate($submissionId, $sla, $channelReminder, $originalEmails);
        $subject = $channelReminder ? $channelReminder->subject : 'Urgent Reminder';

        $this->dispatchEmail($toEmails, $subject, $templateContent);
        $this->logSendSuccess($submissionId, $sla, $channel, $toEmails, $subject);

        return [
            'success' => true,
            'message' => 'Email sent successfully',
            'recipients' => $toEmails,
        ];
    }

    private function resolveEmailRecipients(string $channel): array
    {
        try {
            $couchClient = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');
            $doc = $couchClient->getDoc($channel);
            $slaPic = $this->extractSlaPic($doc);
            if (empty($slaPic)) {
                return [
                    'success' => false,
                    'message' => "No SLA_PIC found for channel '{$channel}'",
                ];
            }

            $parsedEmails = array_filter(array_map('trim', explode(',', $slaPic)), static fn ($email) => $email !== '');
            $invalidEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) === false));
            $validEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false));

            if (! empty($invalidEmails)) {
                Log::warning('Invalid SLA_PIC email(s) found and excluded', [
                    'channel' => $channel,
                    'invalid_emails' => $invalidEmails,
                ]);
            }

            if (empty($validEmails)) {
                return [
                    'success' => false,
                    'message' => "No valid SLA_PIC email found for channel '{$channel}'",
                ];
            }

            return [
                'success' => true,
                'emails' => $validEmails,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to resolve SLA recipient emails', [
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Unable to retrieve SLA recipient emails.',
            ];
        }
    }

    private function extractSlaPic(object $doc): ?string
    {
        if (isset($doc->onboard_setting) && isset($doc->onboard_setting->SLA_PIC)) {
            return $doc->onboard_setting->SLA_PIC;
        }

        if (isset($doc->SLA_PIC)) {
            return $doc->SLA_PIC;
        }

        return null;
    }

    private function resolveTargetEmails(array $originalEmails): array
    {
        // FIXME: Comment this when move to Production
        $testingEmailsPath = storage_path('email_template/channel_emails_for_testing.php');
        if (file_exists($testingEmailsPath)) {
            $emails = include $testingEmailsPath;
            if (is_array($emails) && $emails !== []) {
                return $emails;
            }
        }

        return $originalEmails;
    }

    private function prependTestingNotice(string $templateContent, array $originalEmails): string
    {
        // FIXME: Comment this when move to Production
        $testingNoticePath = storage_path('email_template/channel_email_for_testing.txt');
        if (! file_exists($testingNoticePath)) {
            return $templateContent;
        }

        $testingNotice = file_get_contents($testingNoticePath);
        $testingNotice = str_replace('<%real_email%>', implode(', ', $originalEmails), $testingNotice);

        return $testingNotice."\n\n".$templateContent;
    }

    private function getActiveManualReminder(string $channel): ?ChannelReminder
    {
        $channelReminder = ChannelReminder::where('type', 'manual')
            ->where('channel', $channel)
            ->where('reminder_days', 0)
            ->where('status', 'active')
            ->first();

        Log::info('Channel reminder record used', [
            'channel' => $channel,
            'type' => 'manual',
            'subject' => $channelReminder ? $channelReminder->subject : null,
        ]);

        return $channelReminder;
    }

    private function buildFinalTemplate(string $submissionId, int $sla, ?ChannelReminder $channelReminder, array $originalEmails): string
    {
        $templateContent = $this->createEmailTemplate($submissionId, $sla, $channelReminder);

        return $this->prependTestingNotice($templateContent, $originalEmails);
    }

    private function dispatchEmail(array $toEmails, string $subject, string $templateContent): void
    {
        Mail::raw($templateContent, function ($message) use ($toEmails, $subject) {
            $message->to($toEmails)
                ->subject($subject);
        });
    }

    private function logSendSuccess(string $submissionId, int $sla, string $channel, array $toEmails, string $subject): void
    {
        Log::info('Urgent reminder email sent successfully', [
            'submission_id' => $submissionId,
            'sla' => $sla,
            'channel' => $channel,
            'to' => $toEmails,
            'subject' => $subject,
        ]);
    }

    private function createEmailTemplate(string $submissionId, int $sla, $channelReminder = null): string
    {
        try {
            if ($channelReminder && $channelReminder->body) {
                $templateContent = $channelReminder->body;
                $source = 'database';
            }

            if (! isset($templateContent)) {
                $templatePath = storage_path('email_template/urgent_reminder.txt');

                if (! file_exists($templatePath)) {
                    Log::error('Email template not found', ['path' => $templatePath]);

                    return "Template not found at: {$templatePath}";
                }

                $templateContent = file_get_contents($templatePath);
                $source = 'file';
            }

            Log::info('Template loaded successfully', [
                'source' => $source,
                'content_length' => strlen($templateContent),
            ]);

            $emailContent = str_replace([
                '<%submission_id%>',
                '<%sla%>',
            ], [
                $submissionId,
                $sla,
            ], $templateContent);

            return $emailContent;
        } catch (\Exception $e) {
            Log::error('Error creating email template', [
                'error' => $e->getMessage(),
                'submission_id' => $submissionId,
                'sla' => $sla,
            ]);

            return "Error loading template: {$e->getMessage()}";
        }
    }

    public function exportBulkSubmission(Request $request): array
    {
        $query = $this->buildBulkQuery();
        $this->applyBulkFilters($query, $request);
        $this->applyBulkSortingFromRequest($query, $request);

        $items = $query->get();

        return collect($items)->map(function ($item) {
            $sla = null;
            if ($item->submission_date) {
                if ($item->last_reply_date) {
                    $sla = (int) floor($item->submission_date->diffInDays($item->last_reply_date, false));
                } else {
                    $sla = (int) floor($item->submission_date->diffInDays(now(), false));
                }
            }

            return [
                'submission_id' => (string) $item->submission_id,
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla,
                'total_reply' => $item->total_reply,
                'total_application' => $item->total_application,
                'submission_status' => $item->submission_status,
                'channel' => $item->channel,
                'country' => $item->country,
            ];
        })->toArray();
    }

    public function exportApplicationList(Request $request): array
    {
        $query = $this->buildApplicationQuery();
        $this->filter->applySubmissionIdFilter($query);
        $this->filter->applySingleFilters($query, $request->input('filter', []));

        $order = $request->input('order');
        if (! empty($order) && is_array($order) && isset($order['by'])) {
            $this->applySorting($query, [$order]);
        }

        $items = $query->get();

        return collect($items)->map(function ($item) {
            $sla = $item->sla;

            return [
                'submission_date' => $item->submission_date ? $item->submission_date->format('Y-m-d H:i:s') : null,
                'last_reply_date' => $item->last_reply_date ? $item->last_reply_date->format('Y-m-d H:i:s') : null,
                'sla' => ($sla === null || $sla === 0) ? '-' : $sla,
                'submission_id' => (string) $item->submission_id,
                'application_id' => $item->eform_appid,
                'channel_status' => $item->ob_status,
                'parent_mid' => $item->parent_mid,
                'merchant_id' => $item->merchantID,
                'channel' => $item->channel,
                'onboard_id' => null,
                'onboard_date' => $item->import_date ? $item->import_date->format('Y-m-d H:i:s') : null,
                'country' => $item->country,
                'company_type' => $item->company_type,
            ];
        })->toArray();
    }
}
