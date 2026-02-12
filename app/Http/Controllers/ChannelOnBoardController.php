<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\ChannelOnBoardRequest;
use Exception;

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
    public function sendUrgentReminder(\Illuminate\Http\Request $request)
    {
        $this->logRequest($request, 'Send urgent reminder request.');
        try {
            $submission_batch = $request->input('submission_batch');
            if (empty($submission_batch)) {
                return response()->json([
                    'data' => [
                        'code' => 'ERROR',
                        'message' => 'submission_batch is required',
                        'body' => new \stdClass,
                    ],
                ], 400);
            }

            $data = $this->channelOnBoardSvc->sendUrgentReminder($submission_batch);
            $statusCode = (int) ($data['code'] ?? 200);
            $message = (string) ($data['message'] ?? 'Success.');
            unset($data['code'], $data['message']);

            $response = [
                'data' => [
                    'code' => $statusCode >= 400 ? 'ERROR' : 'SUCCESS',
                    'message' => $message,
                    'body' => empty($data) ? new \stdClass : $data,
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
                    'body' => new \stdClass,
                ],
            ], 500);
        }
    }

    /**
     * Export submission data as Excel file.
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request instance.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse Excel file download.
     */
    public function exportSubmissionData(\Illuminate\Http\Request $request, $submissionBatch)
    {
        \Log::info('Export submission data called', ['batch' => $submissionBatch]);
        $this->logRequest($request, 'Export submission data request.');
        
        try {
            if (empty($submissionBatch)) {
                \Log::error('Empty submission batch');
                return response()->json([
                    'code' => 400,
                    'message' => 'submission_batch is required',
                ], 400);
            }

            \Log::info('Querying database for submission', ['batch' => $submissionBatch]);
            
            $submission = \App\Models\EForm\ChannelApplicationSubmission::query()
                ->where('submission_id', $submissionBatch)
                ->first();

            \Log::info('Query result', ['found' => !is_null($submission)]);

            if (!$submission) {
                $this->logError($request, 'Submission not found', ['submission_batch' => $submissionBatch]);
                return response()->json([
                    'code' => 404,
                    'message' => 'Submission not found',
                ], 404);
            }

            \Log::info('Processing submission data');
            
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
                    $decodedNormalizedData = json_decode($normalizedData, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $submissionData = $decodedNormalizedData;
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

            $filename = "submission_{$submissionBatch}_" . date('YmdHis') . '.csv';

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ];

            $this->logResponse('Exporting submission data', ['filename' => $filename, 'records' => count($submissionData)]);
            \Log::info('Starting CSV stream', ['filename' => $filename]);

            return response()->stream(function () use ($submissionData, $submissionBatch) {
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
}
