<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManualChannelTrigger\TriggerChannelResponseRequest;
use App\Http\Requests\ManualChannelTrigger\TriggerChannelSubmissionRequest;
use App\Services\LogService;
use App\Services\ManualChannelTrigger\ManualChannelTriggerService;
use Exception;

class ManualChannelTriggerController extends Controller
{
    protected ManualChannelTriggerService $service;

    public function __construct(ManualChannelTriggerService $service)
    {
        $this->service = $service;
    }

    /**
     * Trigger channel submission to bank partner (Maybank)
     * POST /api/application/trigger_channel_submission
     */
    public function triggerChannelSubmission(TriggerChannelSubmissionRequest $request)
    {
        LogService::info('triggerChannelSubmission init', [
            'channel' => $request->channel,
            'country' => $request->country ?? 'MY',
        ]);

        try {
            $result = $this->service->triggerBankSubmission(
                $request->channel,
                $request->country ?? 'MY',
                $request->sales_pic ?? null
            );

            if ($result['status'] === 'success') {
                LogService::info('triggerChannelSubmission success', $result);

                return response()->json($result, 200);
            }

            LogService::warning('triggerChannelSubmission no applications found', $result);

            return response()->json($result, 200);

        } catch (Exception $e) {
            LogService::error('triggerChannelSubmission Error', $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Action failed: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simulate channel response from bank partner
     * POST /api/channel_onboard/trigger_channel_response
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function triggerChannelResponse(TriggerChannelResponseRequest $request)
    {
        LogService::info('triggerChannelResponse init', [
            'channel' => $request->channel,
            'submission_id' => $request->submission_id,
            'response_status' => $request->response_status,
        ]);

        try {
            $result = $this->service->triggerChannelResponse(
                $request->channel,
                $request->submission_id,
                $request->response_status
            );

            LogService::info('triggerChannelResponse complete', [
                'submission_id' => $request->submission_id,
                'new_status' => $result['new_submission_status'] ?? null,
            ]);

            return response()->json($result, 200);

        } catch (Exception $e) {
            LogService::error('triggerChannelResponse Error', $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Action failed: '.$e->getMessage(),
            ], 500);
        }
    }
}
