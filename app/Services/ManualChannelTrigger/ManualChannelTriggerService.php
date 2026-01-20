<?php

namespace App\Services\ManualChannelTrigger;

use App\Facades\CouchDb;
use App\Models\EForm\ChannelApplication;
use App\Models\EForm\ChannelApplicationResponse;
use App\Models\EForm\ChannelApplicationSubmission;
use App\Models\EForm\ChannelOfferMerchantDetails;
use App\Services\GearmanService;
use Exception;

class ManualChannelTriggerService
{
    protected GearmanService $gearmanService;

    public function __construct(GearmanService $gearmanService)
    {
        $this->gearmanService = $gearmanService;
    }

    /**
     * Trigger bank submission for channel applications
     */
    public function triggerBankSubmission(string $channel, string $country = 'MY', ?string $salesPic = null): array
    {
        // Get submitted channel applications
        $applications = $this->getSubmittedChannelApplications($channel, $salesPic);

        if ($applications->isEmpty()) {
            return [
                'status' => 'warning',
                'message' => 'No submitted applications found for the specified criteria.',
                'applications' => [],
            ];
        }

        // Build workload for the worker
        $workload = $this->buildBankSubmissionWorkload($channel, $country, $applications);

        // Send task to Gearman worker
        $jobHandle = $this->gearmanService->doBackgroundJob(
            'channel_onboarding_bank_submission',
            json_encode($workload)
        );

        // Prepare response with application details
        $applicationList = $applications->map(function ($app) {
            return [
                'merchantID' => $app->merchantID,
                'ca_id' => $app->ca_id,
                'eform_appid' => $app->eform_appid,
            ];
        })->values()->toArray();

        return [
            'status' => 'success',
            'message' => 'Triggered '.count($applicationList).' applications for channel submission.',
            'job_handle' => $jobHandle,
            'channel' => $channel,
            'country' => $country,
            'applications' => $applicationList,
        ];
    }

    /**
     * Trigger channel response simulation
     * Mimics gmworker_channel_onboard_response.php without reading from email
     *
     * @param  string  $channel  Channel name (e.g., MB2U_QRPay-Pull)
     * @param  int  $submissionId  Submission ID from channel_application_submission table
     * @param  string  $responseStatus  Response status: success, partial, failed
     *
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function triggerChannelResponse(string $channel, int $submissionId, string $responseStatus): array
    {
        // 1. Fetch submission record
        $submission = ChannelApplicationSubmission::find($submissionId);
        if (! $submission) {
            return [
                'status' => 'error',
                'message' => 'Submission not found.',
            ];
        }

        // 2. Fetch all channel applications linked to this submission
        $applications = ChannelApplication::where('submission_id', $submissionId)
            ->where('channel', $channel)
            ->where('ob_status', ChannelApplication::STATUS_BANK_PROCESSING)
            ->with('application')
            ->get();

        if ($applications->isEmpty()) {
            return [
                'status' => 'warning',
                'message' => 'No applications found for this submission.',
                'submission_id' => $submissionId,
            ];
        }

        $results = [];
        $processedCount = 0;
        $failedCount = 0;

        // 3. Determine how many to process based on response_status
        $appsToProcess = $this->getApplicationsToProcess($applications, $responseStatus);

        // 4. Create dummy response record in channel_application_response
        $dummyResponseData = $this->createDummyResponseData($appsToProcess, $responseStatus);

        ChannelApplicationResponse::create([
            'submission_id' => $submissionId,
            'response_message' => serialize(json_encode([
                'email_subject' => '[UAT SIMULATION] '.$channel.' Response',
                'email_from' => 'uat-simulation@fiuu.com',
                'email_date' => now()->toDateTimeString(),
                'attachment_filename' => 'uat_simulation_'.$submissionId.'.xlsx',
                'excel_total_rows' => count($appsToProcess),
                'excel_was_encrypted' => false,
                'response_status' => $responseStatus,
            ])),
            'response_data' => serialize(json_encode($dummyResponseData)),
        ]);

        // 5. Process each application - send to channel_onboarding_manual
        foreach ($appsToProcess as $app) {
            $proceedValue = $this->getProceedValue($responseStatus);

            $workload = $this->buildResponseWorkload($channel, $app, $proceedValue);

            try {
                // Handle failed applications first - update ob_status to Rejected
                if ($proceedValue !== '1') {
                    $app->update(['ob_status' => 'Rejected']);

                    $results[] = [
                        'merchantID' => $app->merchantID,
                        'ca_id' => $app->ca_id,
                        'job_handle' => null,
                        'status' => 'rejected',
                        'proceed' => $proceedValue,
                        'ob_status' => 'Rejected',
                    ];
                    $failedCount++;

                    continue;
                }

                // Success case - send to worker
                $jobHandle = $this->gearmanService->doBackgroundJob(
                    'channel_onboarding_manual',
                    json_encode($workload)
                );

                $results[] = [
                    'merchantID' => $app->merchantID,
                    'ca_id' => $app->ca_id,
                    'job_handle' => $jobHandle,
                    'status' => 'queued',
                    'proceed' => $proceedValue,
                ];
                $processedCount++;
            } catch (Exception $e) {
                $results[] = [
                    'merchantID' => $app->merchantID,
                    'ca_id' => $app->ca_id,
                    'job_handle' => null,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
                $failedCount++;
            }
        }

        // 6. Update submission status
        $newStatus = $this->determineSubmissionStatus($responseStatus);
        $submission->update([
            'submission_status' => $newStatus,
            'total_reply' => $submission->total_reply + 1,
            'last_reply_date' => now(),
        ]);

        return [
            'status' => 'success',
            'message' => "Processed {$processedCount} applications, {$failedCount} failed/skipped.",
            'channel' => $channel,
            'submission_id' => $submissionId,
            'response_status' => $responseStatus,
            'new_submission_status' => $newStatus,
            'results' => $results,
        ];
    }

    /**
     * Get applications to process based on response status
     */
    protected function getApplicationsToProcess($applications, string $responseStatus)
    {
        $total = $applications->count();

        switch ($responseStatus) {
            case 'success':
                // All applications proceed
                return $applications;
            case 'partial':
                // Only first half proceed (simulating partial success)
                $halfCount = (int) ceil($total / 2);

                return $applications->take($halfCount);
            case 'failed':
                // All applications fail
                return $applications;
            default:
                return $applications;
        }
    }

    /**
     * Determine proceed value based on response status
     */
    protected function getProceedValue(string $responseStatus): string
    {
        switch ($responseStatus) {
            case 'success':
                return '1';
            case 'partial':
                return '1';
            case 'failed':
                return 'Rejected by bank partner (UAT simulation)';
            default:
                return '1';
        }
    }

    /**
     * Create dummy response data matching Excel extraction format
     */
    protected function createDummyResponseData($applications, string $responseStatus): array
    {
        $data = [];
        foreach ($applications as $app) {
            $data[] = [
                'merchantID' => $app->merchantID,
                'onboard_id' => $app->ca_id,
                'eform_appid' => $app->eform_appid,
                'channel_add_on_id' => $app->channel_add_on_id,
                'type' => $app->type,
                'name' => $app->name,
                'proceed' => $responseStatus === 'failed' ? 'Rejected by bank' : '1',
                'offer_details_ino' => null,
                'response_status' => $responseStatus,
            ];
        }

        return $data;
    }

    /**
     * Determine new submission status based on response
     */
    protected function determineSubmissionStatus(string $responseStatus): string
    {
        switch ($responseStatus) {
            case 'success':
                return ChannelApplicationSubmission::STATUS_REPLIED;
            case 'partial':
                return ChannelApplicationSubmission::STATUS_PARTIALLY_REPLIED;
            case 'failed':
                return ChannelApplicationSubmission::STATUS_REPLIED;
            default:
                return ChannelApplicationSubmission::STATUS_PARTIALLY_REPLIED;
        }
    }

    /**
     * Get submitted channel applications matching criteria from channel_application table
     */
    protected function getSubmittedChannelApplications(string $channel, ?string $salesPic = null)
    {
        $query = ChannelApplication::where('channel', $channel)
            ->where('ob_status', ChannelApplication::STATUS_SUBMITTED)
            ->whereNotNull('merchantID');

        // Optionally filter by sales_pic if provided
        if (! empty($salesPic)) {
            $query->whereHas('application', function ($q) use ($salesPic) {
                $q->where('sales_pic', $salesPic);
            });
        }

        return $query->with('application')
            ->orderBy('ca_id', 'desc')
            ->get();
    }

    /**
     * Build workload for channel_onboarding_bank_submission worker
     */
    protected function buildBankSubmissionWorkload(string $channel, string $country, $applications): array
    {
        // Group applications by merchantID
        $info = [];
        foreach ($applications as $app) {
            $merchantID = $app->merchantID;
            if (! isset($info[$merchantID])) {
                $info[$merchantID] = [];
            }
            $info[$merchantID][] = [
                'id' => $app->ca_id,
                'eform_appid' => $app->eform_appid,
                'sub_channel' => $app->channel,
                'channel_add_on_id' => $app->channel_add_on_id,
                // Fields from channel_application table
                'type' => $app->type,
                'name' => $app->name,
                'mdr_rate' => $app->mdr_rate,
                'mdr_cost' => $app->mdr_cost,
                'fpx_type' => $app->fpx_type,
                'request_date' => $app->request_date ? $app->request_date->format('Y-m-d H:i:s') : null,
                'parent_company_name' => $app->parent_company_name,
                'fee_option' => $app->fee_option,
                'onflexi' => $app->onflexi,
                // Fields from application relationship
                'business_scale' => $app->application->merchant_size_category ?? '',
                'monthly_tpv' => $app->application->monthly_sales ?? 0,
            ];
        }

        return [
            'channel' => $channel,
            'country' => $country,
            'info' => $info,
            'isDoNormal' => false,
            'date' => date('Y-m-d'),
            'from' => 'api_trigger_manual_submission',
        ];
    }

    /**
     * Build workload for channel_onboarding_manual worker
     * Matches the format from gmworker_channel_onboard_response.php lines 555-570
     */
    protected function buildResponseWorkload(string $channel, $app, string $proceedValue): array
    {
        // Lookup channel_offer_details_ino from channel_offer_merchant_details table
        $channelOfferDetail = ChannelOfferMerchantDetails::where('merchantID', $app->merchantID)
            ->where('channel', $channel)
            ->orderBy('channel_offer_details_ino', 'desc')
            ->first();

        $offerIno = $channelOfferDetail?->channel_offer_details_ino;

        // Lookup channel_onboard_id from CouchDB
        $onboardType = $app->type ?? 'ONLINE';
        $channelOnboardRecord = $this->getChannelOnboardFromCouchDB(
            $app->merchantID,
            $channel,
            $onboardType
        );

        // Use CouchDB onboard_id if found, otherwise fallback to ca_id
        $channelOnboardId = $channelOnboardRecord['id'] ?? $app->ca_id;
        $onboardIdFromCdb = $channelOnboardRecord['id'] ?? null;

        // Base channel_parameter
        $channelParameter = [
            'merchantID' => $app->merchantID,
            'onboard_id' => $onboardIdFromCdb ?? $app->ca_id,
            'eform_appid' => $channelOnboardRecord['eform_appid'] ?? $app->eform_appid,
            'channel_add_on_id' => $channelOnboardRecord['channel_add_on_id'] ?? $app->channel_add_on_id,
            'channel_offer_details_ino' => $channelOnboardRecord['channel_offer_details_ino'] ?? $offerIno,
            'type' => $channelOnboardRecord['type'] ?? $onboardType,
            'proceed' => $proceedValue,
            'response_id' => null,
            'appcode_flag' => 'ADD',
            'submer_flag' => 'ADD',
        ];

        // Add channel-specific parameters for UAT simulation
        $channelParameter = array_merge($channelParameter, $this->getChannelSpecificParams($channel, $app));

        return [
            'merchantID' => $app->merchantID,
            'channel' => $channel,
            'channel_add_on_id' => $channelOnboardRecord['channel_add_on_id'] ?? $app->channel_add_on_id,
            'channel_onboard_id' => $channelOnboardId,
            'applications_id' => $channelOnboardRecord['eform_appid'] ?? $app->eform_appid,
            'channel_offer_details_ino' => $channelOnboardRecord['channel_offer_details_ino'] ?? $offerIno,
            'channel_parameter' => $channelParameter,
            'from' => 'api_trigger_manual_response',
            'isDoNormal' => false,
        ];
    }

    /**
     * Get channel onboard record from CouchDB
     * Uses the 'by_merchant_channel_type' view in 'channel_onboard' database
     */
    protected function getChannelOnboardFromCouchDB(string $merchantID, string $channel, string $onboardType): array
    {
        try {
            // Query CouchDB view with key [merchantID, channel, type]
            $rows = CouchDb::connection('cdb_slave')->view(
                'list',
                'by_merchant_channel_type',
                'channel_onboard',
                ['key' => json_encode([$merchantID, $channel, $onboardType])]
            );

            if (! empty($rows) && isset($rows[0])) {
                $record = $rows[0];

                return [
                    'id' => $record['id'] ?? null,
                    'type' => $record['value']['type'] ?? $onboardType,
                    'ob_status' => $record['value']['ob_status'] ?? null,
                    'eform_appid' => $record['value']['eform_appid'] ?? null,
                    'channel_add_on_id' => $record['value']['channel_add_on_id'] ?? null,
                    'channel_offer_details_ino' => $record['value']['channel_offer_details_ino'] ?? null,
                    'mdr_rate' => $record['value']['mdr_rate'] ?? null,
                    'mdr_cost' => $record['value']['mdr_cost'] ?? null,
                ];
            }
        } catch (Exception $e) {
            // Log error but don't fail - fallback to channel_application data
            \Log::warning('Failed to query CouchDB channel_onboard', [
                'merchantID' => $merchantID,
                'channel' => $channel,
                'type' => $onboardType,
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }

    /**
     * Get channel-specific parameters for UAT simulation
     * These are dummy values that would normally come from bank Excel response
     */
    protected function getChannelSpecificParams(string $channel, $app): array
    {
        $timestamp = time();

        if ($channel === 'MB2U_QRPay-Pull') {
            // Required by MB2U_QRPay_Pull.php setChannelOnboardingManual()
            // See lines 186-192, 257, 270-271
            return [
                'mkey' => 'UAT_MKEY_'.$app->merchantID.'_'.$timestamp,
                'terminal_id' => 'UAT_TID_'.substr($app->merchantID, -8).$timestamp,
                'MID' => 'UAT_MID_'.$app->merchantID,
            ];
        }

        if ($channel === 'MB2U_QRPay-Push') {
            // Required by MB2U_QRPay_Push.php setChannelOnboardingManual()
            // See lines 183-191, 234-235
            return [
                'credential_type' => 'online', // or 'offline'
                'qr_id' => 'MBBQR'.$timestamp, // Must match pattern /^MBBQR\d+$/
                'terminal_id' => 'UAT_TID_'.substr($app->merchantID, -8).$timestamp,
            ];
        }

        // Default empty for other channels
        return [];
    }
}
