<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\PlanChannel;
use App\Models\EForm\PlanChannelInfos;
use App\Models\EForm\PlanInfos;
use Exception;

class StoreChannelService
{
    public function getApplicationStoreChannelInfo(int $applicationsID): array
    {
        try {
            // Get application and plan_infos
            $application = Applications::with(['channelOfferMerchantDetails'])
                ->where('applications_id', $applicationsID)
                ->where('deleted', '0')
                ->first();

            if (! $application) {
                return [];
            }

            $planInfos = PlanInfos::with(['plan'])
                ->where('applications_id', $applicationsID)
                ->where('deleted', '0')
                ->get();

            if ($planInfos->isEmpty()) {
                return [];
            }

            $plans = [];
            foreach ($planInfos as $planInfo) {
                // Get plan channel infos for this plan_infos
                $planChannelInfos = PlanChannelInfos::where('plan_infos_id', $planInfo->plan_infos_id)
                    ->where('deleted', '0')
                    ->get();

                // Get plan channels for cur_cost
                $planChannels = PlanChannel::where('plan_id', $planInfo->plan_id)->get();

                // Build channel data for this plan
                $channels = [];
                foreach ($planChannelInfos as $channelInfo) {
                    $channelOfferDetail = $application->channelOfferMerchantDetails
                        ->where('channel', $channelInfo->channel)
                        ->first();

                    $planChannel = $planChannels->where('channel', $channelInfo->channel)->first();

                    $channels[] = [
                        'channel' => $channelInfo->channel,
                        'pci_rate' => $channelInfo->rate,
                        'comd_rate' => $channelOfferDetail->rate,
                        'pci_cost' => $channelInfo->cost,
                        'comd_cost' => $channelOfferDetail->cost,
                        'cur_cost' => $planChannel->cur_cost ?? '',
                        'channel_offer_details_ino' => $channelOfferDetail->channel_offer_details_ino ?? '',
                        'channel_enabled' => $channelOfferDetail->channel_enabled ?? '',
                    ];
                }

                // Settlement period logic
                $settlementPeriod = $planInfo->settlement_period ?: $planInfo->plan->settlement_period ?? '';

                $plans[] = [
                    'plan_id' => $planInfo->plan_id,
                    'plan_name' => $planInfo->plan->plan_name ?? '',
                    'plan_infos_id' => $planInfo->plan_infos_id,
                    'settlement_period' => $settlementPeriod,
                    'channels' => $channels,
                ];
            }

            // Build nested structure
            return [
                'applications_id' => $application->applications_id,
                'merchantID' => $application->merchantID,
                'plan' => $plans,
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch application store channel information: '.$e->getMessage(), 0, $e);
        }
    }
}
