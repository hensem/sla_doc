<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\PlanInfos;
use App\Models\EForm\StoreInfo;
use App\Models\Master\Profile;
use Exception;

class StoreChannelService
{
    private ChannelSettingsService $channelSettings;

    private PlanChannelService $planChannelService;

    public function __construct(ChannelSettingsService $channelSettings, PlanChannelService $planChannelService)
    {
        $this->channelSettings = $channelSettings;
        $this->planChannelService = $planChannelService;
    }

    public function getApplicationStoreChannelInfo(int $applicationsID): array
    {
        try {
            $application = $this->validateApplication($applicationsID);
            if (! $application) {
                return [];
            }

            $channelSettings = $this->channelSettings->getSettings();
            $storeInfos = StoreInfo::getActiveStoreInfosForApplication($applicationsID);
            if ($storeInfos->isEmpty()) {
                return [];
            }

            $planInfos = PlanInfos::getApplicationPlanInformations($applicationsID);
            $profiles = Profile::getStoreMerchantProfilesWithChannelRates($storeInfos);

            $stores = [];
            foreach ($storeInfos as $storeInfo) {
                $channelDataResult = $this->buildChannelData($profiles[$storeInfo->merchantID] ?? null);
                $plans = $this->buildPlans($planInfos, $storeInfo, $application, $channelDataResult, $channelSettings);

                $stores[] = [
                    'store_infos_id' => $storeInfo->store_infos_id,
                    'merchantID' => $storeInfo->merchantID,
                    'merchant_store_id' => $storeInfo->merchant_store_id,
                    'merchant_store_name' => $storeInfo->merchant_store_name,
                    'merchant_terminal_mid' => $storeInfo->merchant_terminal_mid ?? null,
                    'merchant_terminal_tid' => $storeInfo->merchant_terminal_tid ?? null,
                    'merID' => $channelDataResult['merID'],
                    'plan' => $plans,
                ];
            }

            return [
                'applications_id' => $application->applications_id,
                'merchantID' => $application->merchantID,
                'store_info' => $stores,
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch application store channel information: '.$e->getMessage(), 0, $e);
        }
    }

    private function validateApplication(int $applicationsID): ?Applications
    {
        $application = Applications::where('applications_id', $applicationsID)
            ->first();

        if (! $application) {
            return null;
        }

        // Check if this is SME or ONLINE application only - if yes, show no store channel information message
        // Exception: SME/ONLINE applications with VT device type should display store channel information
        if (! empty($application->sign_up_as)) {
            $signUpAs = strtoupper(trim($application->sign_up_as));
            $transactionType = strtoupper(trim($application->transaction_type));

            // For SME or ONLINE applications, only skip if transaction type does NOT contain VT
            if (($signUpAs === 'SME' || $signUpAs === 'ONLINE') && stripos($transactionType, 'VT') === false) {
                return null;
            }
        }

        return $application;
    }

    private function buildChannelData($profile): array
    {
        $channelData = [];
        $merID = '';

        if (! $profile) {
            return ['channelData' => $channelData, 'merID' => $merID];
        }

        $multiRateResults = $profile->multiRates->map(function ($mr) use ($profile) {
            return (object) [
                'merID' => $profile->merID,
                'merchantID' => $profile->merchantID,
                'channel' => $mr->channel,
                'rate' => $mr->rate,
                'cost' => $mr->cost,
                'cur_cost' => $mr->cur_cost,
                'product_type' => null,
            ];
        });

        $subMultiRateResults = $profile->subMultiRates->map(function ($smr) use ($profile) {
            return (object) [
                'merID' => $profile->merID,
                'merchantID' => $profile->merchantID,
                'channel' => $smr->channel,
                'rate' => $smr->rate,
                'cost' => $smr->cost,
                'cur_cost' => $smr->cur_cost,
                'product_type' => $smr->product_type,
            ];
        });

        $profileResults = $multiRateResults->merge($subMultiRateResults);

        foreach ($profileResults as $row) {
            $chn = $row->channel;
            if (! empty($row->product_type)) {
                $chn .= '|'.$row->product_type;
            }
            $merID = $row->merID;
            $channelData[$chn]['rate'] = $row->rate;
            $channelData[$chn]['cost'] = $row->cost;
            $channelData[$chn]['cur_cost'] = $row->cur_cost;
        }

        return ['channelData' => $channelData, 'merID' => $merID];
    }

    private function buildPlans($planInfos, $storeInfo, $application, $channelDataResult, $channels): array
    {
        $channelData = $channelDataResult['channelData'];

        return $this->planChannelService->buildPlanData($planInfos, $application, $channels, $channelData, $storeInfo);
    }
}
