<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\ChannelOnBoardRequest;
use App\Http\Requests\Applications\ExportResponseDataRequest;
use App\Http\Requests\Applications\ExportSubmissionDataRequest;
use App\Http\Requests\Applications\ExportTableRequest;
use App\Http\Requests\Applications\SendUrgentReminderRequest;
use Exception;
use stdClass;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class ChannelOnBoardController extends ApplicationBaseController
{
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
     * @param  \Illuminate\Http\Request  $request  The HTTP request instance.
     * @return \Illuminate\Http\JsonResponse JSON response with the result.
     */
    public function sendUrgentReminder(SendUrgentReminderRequest $request)
    {
        $this->logRequest($request, 'Send urgent reminder request.');
        try {
            $submissionBatch = (string) $request->validated('submission_id');

            $data = $this->channelOnBoardSvc->sendUrgentReminder($submissionBatch);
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
     * @param  \Illuminate\Http\Request  $request  The HTTP request instance.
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

            // Load CSV headers configuration
            $csvHeaders = require storage_path('csv_headers/submission_data.php');
            $channel = $submission->channel ?? null;
            $headerRow = $csvHeaders[$channel] ?? null;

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
                    $errorDetails['data_preview'] = substr($submissionData, 0, 100);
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

            // Debug: Log array structure
            \Log::debug('Submission data structure', [
                'is_array' => is_array($submissionData),
                'count' => count($submissionData),
                'first_key' => array_key_first($submissionData),
                'first_element_sample' => is_array($submissionData) && !empty($submissionData) ? array_slice($submissionData, 0, 1, true) : null,
            ]);
            
            // Dump first 5 records for inspection
            \Log::debug('First 5 submission records', [
                'records' => array_slice($submissionData, 0, 5, true),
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

            return response()->stream(function () use ($submissionData, $headerRow) {
                $handle = fopen('php://output', 'w');

                // Check if indexed array (multiple records) or associative array (single record)
                $firstKey = array_key_first($submissionData);
                $isIndexed = is_int($firstKey);

                if ($isIndexed) {
                    // Multiple records - write header if available
                    if ($headerRow) {
                        fputcsv($handle, $headerRow);
                    }
                    
                    // Write data rows
                    foreach ($submissionData as $record) {
                        if (is_array($record)) {
                            $row = array_map(function($value) {
                                return is_array($value) ? json_encode($value) : $value;
                            }, $record);
                            fputcsv($handle, $row);
                        }
                    }
                } else {
                    // Single record - keys as header, values as single row
                    $keys = array_keys($submissionData);
                    fputcsv($handle, $keys);

                    $row = [];
                    foreach ($keys as $key) {
                        $value = $submissionData[$key] ?? '';
                        $row[] = is_array($value) ? json_encode($value) : $value;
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
                'code' => 500,
                'message' => 'An error occurred while exporting submission data.',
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

            $mockRequest = new ChannelOnBoardRequest;
            $mockRequest->merge(['filter' => $filter, 'order' => $order]);

            $data = $table === 'submission'
                ? $this->channelOnBoardSvc->exportBulkSubmission($mockRequest)
                : $this->channelOnBoardSvc->exportApplicationList($mockRequest);

            $timestamp = date('YmdHis');
            $csvFilename = "{$table}_export_{$timestamp}.csv";

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$csvFilename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ];

            return response()->stream(function () use ($data) {
                $handle = fopen('php://output', 'w');
                $sanitize = static function ($value) {
                    if (is_array($value) || is_object($value)) {
                        $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    }
                    $value = (string) $value;
                    if ($value !== '' && preg_match('/^[=+@-]/', $value)) {
                        $value = "'".$value;
                    }

                    return $value;
                };

                if (! empty($data)) {
                    fputcsv($handle, array_keys($data[0]));
                    foreach ($data as $row) {
                        fputcsv($handle, array_map($sanitize, $row));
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

            $response = \DB::connection('rds_eform')
                ->table('channel_application_response')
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
                        'string_preview' => substr($responseData, 0, 200),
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
                $sanitize = static function ($value) {
                    if (is_array($value) || is_object($value)) {
                        $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    }
                    $value = (string) $value;
                    if ($value !== '' && preg_match('/^[=+@-]/', $value)) {
                        $value = "'".$value;
                    }

                    return $value;
                };

                if (empty($responseData)) {
                    fclose($handle);

                    return;
                }

                $firstKey = array_key_first($responseData);
                $isIndexed = is_int($firstKey);

                if ($isIndexed) {
                    // Check if first record has string keys (associative array)
                    $firstRecord = reset($responseData);
                    $hasStringKeys = $firstRecord && is_array($firstRecord) && !empty(array_filter(array_keys($firstRecord), 'is_string'));

                    if ($hasStringKeys) {
                        // Has string keys - write header
                        $allKeys = [];
                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $allKeys = array_merge($allKeys, array_keys($record));
                            }
                        }
                        $allKeys = array_unique($allKeys);
                        fputcsv($handle, $allKeys);

                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $row = [];
                                foreach ($allKeys as $key) {
                                    $value = $record[$key] ?? '';
                                    $row[] = $sanitize($value);
                                }
                                fputcsv($handle, $row);
                            }
                        }
                    } else {
                        // Numeric keys only - no header
                        foreach ($responseData as $record) {
                            if (is_array($record)) {
                                $row = array_map($sanitize, $record);
                                fputcsv($handle, $row);
                            }
                        }
                    }
                } else {
                    $keys = array_keys($responseData);
                    fputcsv($handle, $keys);

                    $row = [];
                    foreach ($keys as $key) {
                        $value = $responseData[$key] ?? '';
                        $row[] = $sanitize($value);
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
                'code' => 500,
                'message' => 'An error occurred while exporting response data.',
            ], 500);
        }
    }
}
