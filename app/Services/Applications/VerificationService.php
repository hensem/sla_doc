<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\ApplicationTask;
use App\Models\EForm\ChannelOfferMerchantDetails;
use App\Models\EForm\PlanInfos;
use App\Models\EForm\Task;
use App\Models\Master\Profile;
use App\Services\Task\TaskService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class VerificationService
{
    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function getChannelMdrSettings(int $applicationsId): array
    {
        try {
            $plans = [];

            // Get plan informations for the application
            $planInfos = PlanInfos::getApplicationPlanInformations($applicationsId);

            foreach ($planInfos as $planInfo) {
                $plan = [
                    'plan_id' => $planInfo->plan_id,
                    'plan_name' => $planInfo->plan->plan_name,
                    'plan_infos_id' => $planInfo->plan_infos_id,
                    'settlement_period' => $planInfo->plan->settlement_period ?? 'Default',
                    'channels' => [],
                ];

                // Get channels for this plan
                foreach ($planInfo->planChannelInfos as $planChannelInfo) {
                    $channel = $planChannelInfo->channel;

                    // Get channel offer merchant details
                    $channelOffer = ChannelOfferMerchantDetails::where('applications_id', $applicationsId)
                        ->where('channel', $channel)
                        ->where('channel_enabled', 'Pending')
                        ->first();

                    if ($channelOffer) {
                        // Handle misc_fee - could be PHP serialized data or JSON
                        $miscFeeRaw = $channelOffer->misc_fee ?? '';
                        $miscFee = [];

                        if (! empty($miscFeeRaw)) {
                            // Try to unserialize first (legacy PHP format)
                            $unserialized = unserialize($miscFeeRaw);
                            if ($unserialized !== false) {
                                $miscFee = $unserialized;
                            } else {
                                // Try JSON decode as fallback
                                $jsonDecoded = json_decode($miscFeeRaw, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $miscFee = $jsonDecoded;
                                }
                            }
                        }

                        // Ensure misc_fee is an array
                        $miscFee = is_array($miscFee) ? $miscFee : [];

                        $channelData = [
                            'channel' => $channel,
                            'channel_offer_details_ino' => $channelOffer->channel_offer_details_ino,
                            'rate' => (float) ($channelOffer->rate * 100),
                            'cost' => (float) $channelOffer->cost,
                            'onflexi' => $channelOffer->onflexi ?? 'D',
                            'fee_option' => strtolower($channelOffer->fee_option ?? 'default'),
                            'mdr_charge_type' => $channelOffer->mdr_charge_type ?? '0',
                            'cap_limit' => $channelOffer->cap_limit ?? 'NA',
                            'cap_amt' => (float) ($channelOffer->cap_amt ?? '0.00'),
                            'misc_fee' => [
                                'refund_fee' => (float) ($miscFee['refund_fee'] ?? '0.00'),
                                'gateway_fee' => (float) ($miscFee['gateway_fee'] ?? '0.00'),
                                'chargeback_fee' => (float) ($miscFee['chargeback_fee'] ?? '0.00'),
                            ],
                        ];

                        $plan['channels'][] = $channelData;
                    }
                }

                if (! empty($plan['channels'])) {
                    $plans[] = $plan;
                }
            }

            return ['plans' => $plans];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch channel MDR settings: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function updateChannelMdrSettings(int $applicationsId, array $data): array
    {
        try {
            // Check if there's a pending task with task_id=TASK_SET_MDR_SETTING or TASK_RECHECK_MDR_SETTING for this application
            $pendingTask = ApplicationTask::where('applications_id', $applicationsId)
                ->where('app_task_status', Task::STATUS_IN_PROGRESS)
                ->where(function ($query) {
                    $query->where('task_id', Task::TASK_SET_MDR_SETTING)
                        ->orWhere('task_id', Task::TASK_RECHECK_MDR_SETTING);
                })
                ->first();

            if (! $pendingTask) {
                throw new Exception('No application task found');
            }

            // Get application details to check application_type
            $application = Applications::where('applications_id', $applicationsId)->first();
            if (! $application) {
                throw new Exception('Application not found');
            }

            $history = '';
            $applicationType = $application->application_type;
            $userEmail = auth()->check() ? auth()->user()->email : 'system';

            // Process plan updates
            foreach ($data['plans'] as $planData) {
                // Process settlement period update
                if ($applicationType != Applications::TYPE_STORE_ADDON) {
                    // Update plan_infos for regular applications
                    PlanInfos::where('plan_infos_id', $planData['plan_infos_id'])
                        ->update([
                            'settlement_period' => $planData['settlement_period'] ?? null,
                        ]);
                }

                // Process channel updates
                foreach ($planData['channels'] as $channelData) {
                    $channel = $channelData['channel'];
                    $rate = $channelData['rate'] / 100; // Convert percentage to decimal
                    $cost = $channelData['cost'];

                    // Prepare misc_fee using PHP serialize (matching legacy system)
                    $miscFee = [
                        'refund_fee' => $channelData['misc_fee']['refund_fee'] ?? 0,
                        'gateway_fee' => $channelData['misc_fee']['gateway_fee'] ?? 0,
                        'chargeback_fee' => $channelData['misc_fee']['chargeback_fee'] ?? 0,
                    ];

                    // Update channel offer merchant details
                    $updateData = [
                        'fee_option' => $channelData['fee_option'] ?? 'default',
                        'onflexi' => $channelData['onflexi'] ?? 'D',
                        'rate' => $rate,
                        'cost' => $cost,
                        'mdr_charge_type' => (int) ($channelData['mdr_charge_type'] ?? 0),
                        'cap_limit' => $channelData['cap_limit'] ?? 'NA',
                        'cap_amt' => $channelData['cap_amt'] ?? 0,
                        'misc_fee' => serialize($miscFee), // Use PHP serialize like legacy system
                    ];

                    $updated = ChannelOfferMerchantDetails::where('applications_id', $applicationsId)
                        ->where('channel', $channelData['channel'])
                        ->where('channel_offer_details_ino', $channelData['channel_offer_details_ino'])
                        ->where('channel_enabled', 'Pending')
                        ->update($updateData);

                    if ($updated > 0) {
                        // Log changes for history
                        $history .= date('Y-m-d H:i:s').' - rate changed to '.$rate.' by '.$userEmail.' ['.$channel."]\n";
                        $history .= date('Y-m-d H:i:s').' - cost changed to '.$cost.' by '.$userEmail.' ['.$channel."]\n";
                        $history .= date('Y-m-d H:i:s').' - misc_fee changed to '.serialize($miscFee).' by '.$userEmail.' ['.$channel."]\n";
                    }
                }
            }

            // Update applications history if there are changes
            if (! empty($history)) {
                $currentHistory = $application->applications_history ?? '';
                $application->update([
                    'applications_history' => $currentHistory."\n".$history,
                ]);
            }

            // Update task status to completed
            $taskService = app(TaskService::class);
            $taskService->updateApplicationTaskStatus((object) [
                'applications_id' => $applicationsId,
                'task_id' => $pendingTask->task_id,
                'app_task_completed_at' => now()->format('Y-m-d H:i:s'),
                'app_task_status' => Task::STATUS_COMPLETED,
            ]);

            return [
                'code' => 'SUCCESS',
                'message' => 'Success.',
                'body' => [
                    'applications_id' => $applicationsId,
                ],
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to update channel MDR settings: '.$e->getMessage(), 0, $e);
        }
    }

    public function getPossibleMerchantIds(string $searchCompany): array
    {
        try {
            // Search for merchants where company name matches the first 6 characters
            $searchPattern = substr($searchCompany, 0, 6).'%';

            $merchants = Profile::select('merchantID', 'company', 'parent')
                ->where('company', 'LIKE', $searchPattern)
                ->orderBy('company')
                ->get()
                ->map(function ($merchant) {
                    return [
                        'merchant_id' => $merchant->merchantID,
                        'company' => $merchant->company,
                        'parent' => $merchant->parent,
                    ];
                })
                ->toArray();

            return [
                'search_company' => $searchCompany,
                'possible_merchants' => $merchants,
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch possible merchant IDs: '.$e->getMessage(), 0, $e);
        }
    }
}
