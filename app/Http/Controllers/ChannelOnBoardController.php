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
                    'code' => 400,
                    'message' => 'submission_batch is required',
                ], 400);
            }

            $data = $this->channelOnBoardSvc->sendUrgentReminder($submission_batch);
            $this->logResponse('Send urgent reminder response.', $data);

            return response()->json($data, $data['code']);
        } catch (Exception $e) {
            $this->logError($request, 'Error sending urgent reminder', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while sending urgent reminder.',
            ], 500);
        }
    }
}
