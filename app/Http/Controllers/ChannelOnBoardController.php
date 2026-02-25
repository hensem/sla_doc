<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\ChannelOnBoard\AddToResubmitRequest;
use App\Http\Requests\ChannelOnBoard\CancelResubmitRequest;
use App\Http\Requests\ChannelOnBoard\ChannelOnBoardRequest;
use App\Http\Requests\ChannelOnBoard\ExportResponseDataRequest;
use App\Http\Requests\ChannelOnBoard\ExportSubmissionDataRequest;
use App\Http\Requests\ChannelOnBoard\ExportTableRequest;
use App\Http\Requests\ChannelOnBoard\GetResubmitListRequest;
use App\Http\Requests\ChannelOnBoard\SendUrgentReminderRequest;
use Exception;
use stdClass;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class ChannelOnBoardController extends ApplicationBaseController
{
    private const RESUBMIT_FILTER_COLUMNS = [
        'business_type', 'business_type_description', 'company',
        'compRegNo', 'address', 'postcode', 'state',
        'PIC', 'picMobile', 'picEmail',
    ];

    /**
     * Sanitize a value for safe CSV output (prevents formula injection).
     *
     * @param  mixed  $value  The value to sanitize.
     * @return string The sanitized value.
     */
    private function sanitizeCsvValue($value): string
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        $value = (string) $value;
        if ($value !== '' && preg_match('/^\s*[-=+@]/', $value)) {
            $value = "'".$value;
        }

        return $value;
    }

    /**
     * Retrieves bulk application submission data.
     *
     * @param  ChannelOnBoardRequest  $request  The request containing parameters for bulk submission.
     * @return \Illuminate\Http\JsonResponse JSON response with the bulk submission data.
     */
    public function getBulkApplicationSubmission(ChannelOnBoardRequest $request)
    {
        $this->logRequest($request, 'Bulk application submission request.');
        try {
            $data = $this->channelOnBoardSvc->getBulkApplicationSubmission($request);
            $this->logResponse('Bulk application submission response.', $data);

            return response()->json($data);
        } catch (Exception $e) {
            $this->logError($request, 'Error fetching bulk application submission', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching bulk application submissions.',
            ], 500);
        }
    }

    /**
     * Retrieves channel application list data.
     *
     * @param  ChannelOnBoardRequest  $request  The request containing parameters for application list.
     * @return \Illuminate\Http\JsonResponse JSON response with the application list data.
     */
    public function getChannelApplicationList(ChannelOnBoardRequest $request)
    {
        $this->logRequest($request, 'Channel application list request.');
        try {
            $data = $this->channelOnBoardSvc->getChannelApplicationList($request);
            $this->logResponse('Channel application list response.', $data);

            return response()->json($data);
        } catch (Exception $e) {
            $this->logError($request, 'Error fetching single applications in bulk', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching single applications in bulk.',
            ], 500);
        }
    }

    /**
     * Send urgent reminder email for a submission batch.
     *
     * @param  SendUrgentReminderRequest  $request  The HTTP request instance.
     * @return \Illuminate\Http\JsonResponse JSON response with the result.
     */
    public function sendUrgentReminder(SendUrgentReminderRequest $request)
    {
        $this->logRequest($request, 'Send urgent reminder request.');
        try {
            $submissionId = (string) $request->validated('submission_id');

            $data = $this->channelOnBoardSvc->sendUrgentReminder($submissionId);
            $statusCode = (int) ($data['code'] ?? 200);
            $message = (string) ($data['message'] ?? 'Success.');
            unset($data['code'], $data['message']);

            $response = [
                'data' => [
                    'code' => $statusCode >= 400 ? 'ERROR' : 'SUCCESS',
                    'message' => $message,
                    'body' => empty($data) ? new stdClass : $data,
                ],
            ];

            $this->logResponse('Send urgent reminder response.', $response);

            return response()->json($response, $statusCode);
        } catch (Exception $e) {
            $this->logError($request, 'Error sending urgent reminder', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while sending urgent reminder.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Export submission data as Excel file.
     *
     * @param  ExportSubmissionDataRequest  $request  The HTTP request instance.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse Excel file download.
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    public function exportSubmissionData(ExportSubmissionDataRequest $request)
    {
        $this->logRequest($request, 'Export submission data request.');

        try {
            $submissionBatch = (string) $request->validated('submission_batch');

            $submission = \App\Models\EForm\ChannelApplicationSubmission::query()
                ->where('submission_id', $submissionBatch)
                ->first();

            if (! $submission) {
                $this->logError($request, 'Submission not found', ['submission_batch' => $submissionBatch]);

                return response()->json([
                    'code' => 404,
                    'message' => 'Submission not found',
                ], 404);
            }

            \Log::debug('Processing submission data');

            $rawSubmissionData = $submission->getRawOriginal('submission_app_data');
            $submissionData = $rawSubmissionData;

            if ($rawSubmissionData === null || $rawSubmissionData === '') {
                \Log::error('Empty submission_app_data');
                $this->logError($request, 'Empty submission_app_data', ['submission_batch' => $submissionBatch]);

                return response()->json([
                    'code' => 400,
                    'message' => 'No submission data available',
                ], 400);
            }

            if (is_array($submission->submission_app_data)) {
                $submissionData = $submission->submission_app_data;
            }

            if (is_string($submissionData)) {
                // Try HTML entity decode first
                $decoded = html_entity_decode($submissionData, ENT_QUOTES, 'UTF-8');
                if ($decoded !== $submissionData) {
                    $submissionData = $decoded;
                }

                // Remove outer quotes if present
                $submissionData = trim($submissionData);
                if (preg_match('/^"(.*)"$/s', $submissionData, $matches)) {
                    $submissionData = $matches[1];
                }

                // Unescape escaped quotes
                $submissionData = str_replace('\"', '"', $submissionData);

                $decodedData = json_decode($submissionData, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $submissionData = $decodedData;
                } else {
                    // Try stripslashes as fallback
                    $normalizedData = stripslashes($submissionData);
                    $decodedNorm = json_decode($normalizedData, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $submissionData = $decodedNorm;
                    }
                }
            } elseif ($submissionData instanceof \stdClass) {
                $submissionData = (array) $submissionData;
            }

            if (! is_array($submissionData) || empty($submissionData)) {
                $errorDetails = [
                    'submission_batch' => $submissionBatch,
                    'data_type' => gettype($submissionData),
                ];

                if (is_string($submissionData)) {
                    $errorDetails['json_error'] = json_last_error_msg();
                    $errorDetails['data_preview_length'] = strlen($submissionData);
                }

                $this->logError($request, 'Invalid submission data', $errorDetails);

                $message = 'Invalid submission data';
                if (! is_array($submissionData)) {
                    $message .= ': Data is '.gettype($submissionData).', expected array';
                } elseif (empty($submissionData)) {
                    $message .= ': Data is empty';
                }

                return response()->json([
                    'code' => 400,
                    'message' => $message,
                ], 400);
            }

            $filename = "submission_{$submissionBatch}_".date('YmdHis').'.csv';

            \Log::debug('Submission data structure', [
                'is_array' => is_array($submissionData),
                'count' => count($submissionData),
                'first_key' => array_key_first($submissionData),
            ]);

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ];

            $this->logResponse('Exporting submission data', ['filename' => $filename, 'records' => count($submissionData)]);
            \Log::debug('Starting CSV stream', ['filename' => $filename]);

            return response()->stream(function () use ($submissionData) {
                $handle = fopen('php://output', 'w');

                // Check if indexed array (multiple records) or associative array (single record)
                $firstKey = array_key_first($submissionData);
                $isIndexed = is_int($firstKey);

                if ($isIndexed) {
                    // Multiple records - check if first record has string keys
                    $firstRecord = reset($submissionData);
                    if (is_array($firstRecord)) {
                        $firstRecordKeys = array_keys($firstRecord);
                        $hasStringKeys = ! empty(array_filter($firstRecordKeys, 'is_string'));
                        
                        if ($hasStringKeys) {
                            // Write header only if keys are strings
                            fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], $firstRecordKeys));
                        }
                    }

                    // Write data rows
                    foreach ($submissionData as $record) {
                        if (is_array($record)) {
                            $row = array_map([$this, 'sanitizeCsvValue'], $record);
                            fputcsv($handle, $row);
                        }
                    }
                } else {
                    // Single record - keys as header, values as single row
                    $keys = array_keys($submissionData);
                    fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], $keys));

                    $row = [];
                    foreach ($keys as $key) {
                        $value = $submissionData[$key] ?? '';
                        $row[] = $this->sanitizeCsvValue($value);
                    }
                    fputcsv($handle, $row);
                }

                fclose($handle);
            }, 200, $headers);

        } catch (Exception $e) {
            $this->logError($request, 'Error exporting submission data', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while exporting submission data.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Export table data as CSV (optionally zipped).
     *
     * @param  ExportTableRequest  $request  The HTTP request instance.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse CSV or ZIP file download.
     */
    public function exportTable(ExportTableRequest $request)
    {
        $this->logRequest($request, 'Export table request.');

        try {
            $validated = $request->validated();
            $table = $validated['table'];
            $filter = $validated['filter'] ?? [];
            $order = $validated['order'] ?? [];

            $serviceRequest = \Illuminate\Http\Request::create('', 'POST', [
                'filter' => $filter,
                'order' => $order,
            ]);

            $data = $table === 'submission'
                ? $this->channelOnBoardSvc->exportBulkSubmission($serviceRequest)
                : $this->channelOnBoardSvc->exportApplicationList($serviceRequest);

            $timestamp = date('YmdHis');
            $csvFilename = "{$table}_export_{$timestamp}.csv";

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$csvFilename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ];

            return response()->stream(function () use ($data) {
                $handle = fopen('php://output', 'w');

                if (! empty($data)) {
                    fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], array_keys($data[0])));
                    foreach ($data as $row) {
                        fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], $row));
                    }
                }

                fclose($handle);
            }, 200, $headers);

        } catch (Exception $e) {
            $this->logError($request, 'Error exporting table', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while exporting table data.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Export response data as CSV file.
     *
     * @param  ExportResponseDataRequest  $request  The HTTP request instance.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse CSV file download.
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.ErrorControlOperator)
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    public function exportResponseData(ExportResponseDataRequest $request)
    {
        $this->logRequest($request, 'Export response data request.');

        try {
            $submissionId = (int) $request->validated('submission_id');

            $response = \App\Models\EForm\ChannelApplicationResponse::query()
                ->where('submission_id', $submissionId)
                ->orderBy('response_id', 'desc')
                ->first();

            if (! $response) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Response not found',
                ], 404);
            }

            $rawResponseData = $response->response_data;
            if ($rawResponseData === null || $rawResponseData === '') {
                return response()->json([
                    'code' => 400,
                    'message' => 'No response data available',
                ], 400);
            }

            $responseData = @unserialize($rawResponseData, ['allowed_classes' => false]);
            if ($responseData === false) {
                $responseData = @json_decode($rawResponseData, true);
            }

            if (is_string($responseData)) {
                $temp = @unserialize($responseData, ['allowed_classes' => false]);
                if ($temp !== false) {
                    $responseData = $temp;
                }
            }

            if (is_string($responseData)) {
                $decoded = json_decode($responseData, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $responseData = $decoded;
                } else {
                    \Log::error('Failed to decode JSON from string', [
                        'submission_id' => $submissionId,
                        'json_error' => json_last_error_msg(),
                        'string_preview_length' => strlen($responseData),
                    ]);
                }
            }

            if ($responseData === null || $responseData === false || ! is_array($responseData)) {
                \Log::error('Failed to parse response data', [
                    'submission_id' => $submissionId,
                    'data_type' => gettype($responseData),
                    'raw_length' => strlen($rawResponseData),
                ]);

                return response()->json([
                    'code' => 400,
                    'message' => 'Invalid response data structure',
                ], 400);
            }

            $filename = "response_{$submissionId}_".date('YmdHis').'.csv';

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ];

            return response()->stream(function () use ($responseData) {
                $handle = fopen('php://output', 'w');

                if (empty($responseData)) {
                    fclose($handle);

                    return;
                }

                $firstKey = array_key_first($responseData);
                $isIndexed = is_int($firstKey);

                if ($isIndexed) {
                    // Check if first record has string keys (associative array)
                    $firstRecord = reset($responseData);
                    $hasStringKeys = $firstRecord && is_array($firstRecord) && ! empty(array_filter(array_keys($firstRecord), 'is_string'));

                    if ($hasStringKeys) {
                        // Has string keys - write header
                        $allKeys = [];
                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $allKeys = array_merge($allKeys, array_keys($record));
                            }
                        }
                        $allKeys = array_unique($allKeys);
                        fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], $allKeys));

                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $row = [];
                                foreach ($allKeys as $key) {
                                    $value = $record[$key] ?? '';
                                    $row[] = $this->sanitizeCsvValue($value);
                                }
                                fputcsv($handle, $row);
                            }
                        }
                    } else {
                        // Numeric keys only - no header, write data directly
                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $row = array_map([$this, 'sanitizeCsvValue'], $record);
                                fputcsv($handle, $row);
                            }
                        }
                    }
                } else {
                    $keys = array_keys($responseData);
                    fputcsv($handle, array_map([$this, 'sanitizeCsvValue'], $keys));

                    $row = [];
                    foreach ($keys as $key) {
                        $value = $responseData[$key] ?? '';
                        $row[] = $this->sanitizeCsvValue($value);
                    }
                    fputcsv($handle, $row);
                }

                fclose($handle);
            }, 200, $headers);

        } catch (Exception $e) {
            $this->logError($request, 'Error exporting response data', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while exporting response data.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Add applications to resubmit status.
     *
     * @param  AddToResubmitRequest  $request  The HTTP request instance.
     * @return \Illuminate\Http\JsonResponse JSON response with the result.
     */
    public function addToResubmit(AddToResubmitRequest $request)
    {
        $this->logRequest($request, 'Add to resubmit request.');

        try {
            $caIds = $request->validated('ca_id');

            $applications = \DB::connection('rds_eform')
                ->table('channel_application')
                ->whereIn('ca_id', $caIds)
                ->get(['ca_id', 'ob_status']);

            $foundIds = $applications->pluck('ca_id')->all();
            $missingIds = array_values(array_diff($caIds, $foundIds));

            if ($applications->isEmpty()) {
                return response()->json([
                    'data' => [
                        'code' => 'ERROR',
                        'message' => 'No applications found',
                        'body' => new stdClass,
                    ],
                ], 404);
            }

            $rejectedIds = [];
            $nonRejectedIds = [];

            foreach ($applications as $app) {
                if ($app->ob_status === 'Rejected') {
                    $rejectedIds[] = $app->ca_id;

                    continue;
                }

                $nonRejectedIds[] = $app->ca_id;
            }

            if (! empty($rejectedIds)) {
                $candidateRejectedIds = $rejectedIds;
                $updatableRejectedIds = \DB::connection('rds_eform')
                    ->table('channel_application')
                    ->whereIn('ca_id', $rejectedIds)
                    ->where('ob_status', 'Rejected')
                    ->pluck('ca_id')
                    ->all();

                \DB::connection('rds_eform')
                    ->table('channel_application')
                    ->whereIn('ca_id', $updatableRejectedIds)
                    ->where('ob_status', 'Rejected')
                    ->update(['ob_status' => 'Resubmit']);

                $staleRejectedIds = array_values(array_diff($candidateRejectedIds, $updatableRejectedIds));
                if (! empty($staleRejectedIds)) {
                    $nonRejectedIds = array_values(array_unique(array_merge($nonRejectedIds, $staleRejectedIds)));
                }
                $rejectedIds = $updatableRejectedIds;
            }

            if (! empty($nonRejectedIds) || ! empty($missingIds)) {
                return response()->json([
                    'data' => [
                        'code' => 'PARTIAL_SUCCESS',
                        'message' => 'Some applications were not in Rejected status',
                        'body' => [
                            'updated' => $rejectedIds,
                            'not_updated' => $nonRejectedIds,
                            'not_found' => $missingIds,
                        ],
                    ],
                ], 207);
            }

            return response()->json([
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'All applications updated to Resubmit status',
                    'body' => [
                        'updated' => $rejectedIds,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            $this->logError($request, 'Error adding to resubmit', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while updating applications.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Cancel resubmit applications.
     *
     * @param  CancelResubmitRequest  $request  The HTTP request instance.
     * @return \Illuminate\Http\JsonResponse JSON response with the result.
     */
    public function cancelResubmit(CancelResubmitRequest $request)
    {
        $this->logRequest($request, 'Cancel resubmit request.');

        try {
            $caIds = $request->validated('ca_id');

            $applications = \DB::connection('rds_eform')
                ->table('channel_application')
                ->whereIn('ca_id', $caIds)
                ->get(['ca_id', 'ob_status']);

            $foundIds = $applications->pluck('ca_id')->all();
            $missingIds = array_values(array_diff($caIds, $foundIds));

            if ($applications->isEmpty()) {
                return response()->json([
                    'data' => [
                        'code' => 'ERROR',
                        'message' => 'No applications found',
                        'body' => new stdClass,
                    ],
                ], 404);
            }

            $resubmitIds = [];
            $nonResubmitIds = [];

            foreach ($applications as $app) {
                if ($app->ob_status === 'Resubmit') {
                    $resubmitIds[] = $app->ca_id;

                    continue;
                }

                $nonResubmitIds[] = $app->ca_id;
            }

            if (! empty($resubmitIds)) {
                $candidateResubmitIds = $resubmitIds;
                $updatableResubmitIds = \DB::connection('rds_eform')
                    ->table('channel_application')
                    ->whereIn('ca_id', $resubmitIds)
                    ->where('ob_status', 'Resubmit')
                    ->pluck('ca_id')
                    ->all();

                \DB::connection('rds_eform')
                    ->table('channel_application')
                    ->whereIn('ca_id', $updatableResubmitIds)
                    ->where('ob_status', 'Resubmit')
                    ->update(['ob_status' => 'Rejected']);

                $staleResubmitIds = array_values(array_diff($candidateResubmitIds, $updatableResubmitIds));
                if (! empty($staleResubmitIds)) {
                    $nonResubmitIds = array_values(array_unique(array_merge($nonResubmitIds, $staleResubmitIds)));
                }
                $resubmitIds = $updatableResubmitIds;
            }

            if (! empty($nonResubmitIds) || ! empty($missingIds)) {
                return response()->json([
                    'data' => [
                        'code' => 'PARTIAL_SUCCESS',
                        'message' => 'Some applications were not in Resubmit status',
                        'body' => [
                            'updated' => $resubmitIds,
                            'not_updated' => $nonResubmitIds,
                            'not_found' => $missingIds,
                        ],
                    ],
                ], 207);
            }

            return response()->json([
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'All applications updated to Rejected status',
                    'body' => [
                        'updated' => $resubmitIds,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            $this->logError($request, 'Error canceling resubmit', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while updating applications.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Get resubmit list.
     *
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     *
     * @param  GetResubmitListRequest  $request  The HTTP request instance.
     * @return \Illuminate\Http\JsonResponse JSON response with the result.
     */
    public function getResubmitList(GetResubmitListRequest $request)
    {
        $this->logRequest($request, 'Get resubmit list request.');

        try {
            $filter = $request->validated('filter', []);
            $order = $request->validated('order', []);
            $pagination = $request->validated('pagination', []);

            $query = \DB::connection('rds_eform')
                ->table('channel_application as ca')
                ->leftJoin('applications as a', 'ca.merchantID', '=', 'a.merchantID')
                ->where('ca.ob_status', 'Resubmit')
                ->where(function ($q) {
                    $q->whereNull('a.deleted')
                        ->orWhere('a.deleted', '0');
                })
                ->select(
                    'ca.ca_id',
                    \DB::raw('COALESCE(a.brand_name, a.DBA) as brand_name'),
                    'a.business_type',
                    'a.business_type_description',
                    'a.company',
                    'a.compRegNo',
                    'a.address',
                    'a.postcode',
                    'a.state',
                    'a.PIC',
                    'a.picMobile',
                    'a.picEmail',
                    \DB::raw("'' as mdr_charges"),
                    \DB::raw("'' as mdr_changes"),
                    'ca.merchantID'
                );

            // apply dynamic filters & sorting via helpers
            $this->applyResubmitFilters($query, $filter);
            $this->applyResubmitSorting($query, $order);

            // Get total count
            $total = $query->count();

            // Apply pagination
            $pageNo = $pagination['page_no'] ?? 1;
            $perPage = $pagination['total_per_page'] ?? 20;
            $offset = ($pageNo - 1) * $perPage;

            $data = $query->offset($offset)->limit($perPage)->get();

            $response = [
                'data' => $data,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $pageNo,
                    'last_page' => (int) ceil($total / $perPage),
                    'from' => $total > 0 ? $offset + 1 : 0,
                    'to' => min($offset + $perPage, $total),
                ],
            ];

            $this->logResponse('Get resubmit list response.', [
                'total' => $response['pagination']['total'],
                'per_page' => $response['pagination']['per_page'],
                'current_page' => $response['pagination']['current_page'],
                'last_page' => $response['pagination']['last_page'],
            ]);

            return response()->json($response);

        } catch (Exception $e) {
            $this->logError($request, 'Error getting resubmit list', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while fetching resubmit list.',
                    'body' => new stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Apply resubmit list filters to the query builder.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyResubmitFilters($query, array $filter): void
    {
        foreach ($filter as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (in_array($key, ['mdr_charges', 'mdr_changes'])) {
                continue;
            }

            if ($key === 'brand_name') {
                $query->where(function ($q) use ($value) {
                    $q->where('a.brand_name', 'like', "%{$value}%")
                        ->orWhere('a.DBA', 'like', "%{$value}%");
                });

                continue;
            }

            if ($key === 'ca_id') {
                $query->where('ca.ca_id', $value);

                continue;
            }

            if ($key === 'merchantID') {
                $query->where('ca.merchantID', 'like', "%{$value}%");

                continue;
            }

            if (in_array($key, self::RESUBMIT_FILTER_COLUMNS, true)) {
                $query->where("a.{$key}", 'like', "%{$value}%");
            }
        }
    }

    /**
     * Apply ordering for resubmit list query.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyResubmitSorting($query, array $order): void
    {
        if (empty($order['by'])) {
            return;
        }

        $sortColumn = $order['by'];
        $sortDirection = $order['in'] ?? 'asc';

        if (in_array($sortColumn, ['mdr_charges', 'mdr_changes'])) {
            // nothing to do
            return;
        }

        if ($sortColumn === 'ca_id') {
            $query->orderBy('ca.ca_id', $sortDirection);

            return;
        }

        if ($sortColumn === 'merchantID') {
            $query->orderBy('ca.merchantID', $sortDirection);

            return;
        }

        if ($sortColumn === 'brand_name') {
            $query->orderBy(\DB::raw('COALESCE(a.brand_name, a.DBA)'), $sortDirection);

            return;
        }

        $query->orderBy("a.{$sortColumn}", $sortDirection);
    }
}
