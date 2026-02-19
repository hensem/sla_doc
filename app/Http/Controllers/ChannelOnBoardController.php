<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\ChannelOnBoardRequest;
use App\Http\Requests\Applications\ExportSubmissionDataRequest;
use App\Http\Requests\Applications\SendUrgentReminderRequest;
use Exception;
use stdClass;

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
            // Store filter and order in session for export
            session(['export_submission_filter' => $request->input('filter', [])]);
            session(['export_submission_order' => $request->input('order', [])]);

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
            // Store filter and order in session for export
            session(['export_application_filter' => $request->input('filter', [])]);
            session(['export_application_order' => $request->input('order', [])]);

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
                $decodedData = json_decode($submissionData, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $submissionData = $decodedData;
                } else {
                    // Handle over-escaped JSON payloads, e.g. [[\"a\"]]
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
                $this->logError($request, 'Invalid submission data', [
                    'submission_batch' => $submissionBatch,
                    'data_type' => gettype($submissionData),
                ]);

                return response()->json([
                    'code' => 400,
                    'message' => 'Invalid submission data',
                ], 400);
            }

            $filename = "submission_{$submissionBatch}_".date('YmdHis').'.csv';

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
                    // Multiple records - get all unique keys as headers
                    $allKeys = [];
                    foreach ($submissionData as $record) {
                        if (is_array($record)) {
                            $allKeys = array_merge($allKeys, array_keys($record));
                        }
                    }
                    $allKeys = array_unique($allKeys);

                    // Write header
                    fputcsv($handle, $allKeys);

                    // Write data rows
                    foreach ($submissionData as $record) {
                        if (is_array($record)) {
                            $row = [];
                            foreach ($allKeys as $key) {
                                $value = $record[$key] ?? '';
                                $row[] = is_array($value) ? json_encode($value) : $value;
                            }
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
     * @param  \Illuminate\Http\Request  $request  The HTTP request instance.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse CSV or ZIP file download.
     */
    public function exportTable(\Illuminate\Http\Request $request)
    {
        $this->logRequest($request, 'Export table request.');

        try {
            $table = $request->input('table');
            $onboardType = $request->input('onboard_type');

            if (! in_array($table, ['submission', 'application'])) {
                return response()->json([
                    'data' => [
                        'code' => 'ERROR',
                        'message' => 'Invalid table parameter. Must be "submission" or "application".',
                        'body' => new stdClass,
                    ],
                ], 400);
            }

            if ($onboardType !== 'manual') {
                return response()->json([
                    'data' => [
                        'code' => 'ERROR',
                        'message' => 'Invalid onboard_type parameter. Must be "manual".',
                        'body' => new stdClass,
                    ],
                ], 400);
            }

            if ($table === 'submission') {
                $filter = session('export_submission_filter', []);
                $order = session('export_submission_order', []);
            } else {
                $filter = session('export_application_filter', []);
                $order = session('export_application_order', []);
            }

            $mockRequest = new ChannelOnBoardRequest;
            $mockRequest->merge(['filter' => $filter, 'order' => $order]);

            if ($table === 'submission') {
                $data = $this->channelOnBoardSvc->exportBulkSubmission($mockRequest);
            } else {
                $data = $this->channelOnBoardSvc->exportApplicationList($mockRequest);
            }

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
                    fputcsv($handle, array_keys($data[0]));
                    foreach ($data as $row) {
                        fputcsv($handle, $row);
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

    private function generateCsvContent(array $data): string
    {
        $output = fopen('php://temp', 'r+');

        if (! empty($data)) {
            fputcsv($output, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }

        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);

        return $content;
    }
}
