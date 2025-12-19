<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\PlanInfos;
use App\Models\Master\Profile;
use Exception;

class ChannelService
{
    private ChannelSettingsService $channelSettings;

    private PlanChannelService $planChannelService;

    public function __construct(ChannelSettingsService $channelSettings, PlanChannelService $planChannelService)
    {
        $this->channelSettings = $channelSettings;
        $this->planChannelService = $planChannelService;
    }

    public function getApplicationChannelInfo(int $applicationsID): array
    {
        try {
            $application = $this->validateApplication($applicationsID);
            if (! $application) {
                return [];
            }

            $channelSettings = $this->channelSettings->getSettings();
            $merID = Profile::findMerIDByMerchantID($application->merchantID);
            $planInfos = PlanInfos::getApplicationPlanInformations($applicationsID);

            if ($planInfos->isEmpty()) {
                return [];
            }

            $plans = $this->buildPlanChannels($planInfos, $application, $channelSettings);

            return [
                'applications_id' => $application->applications_id,
                'merchantID' => $application->merchantID,
                'merID' => $merID,
                'plan' => $plans,
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch application channel information: '.$e->getMessage(), 0, $e);
        }
    }

    private function validateApplication(int $applicationsID): ?Applications
    {
        return Applications::where('applications_id', $applicationsID)
            ->first();
    }

    private function buildPlanChannels($planInfos, $application, $channels): array
    {
        // Use shared PlanChannelService with application context (no store info)
        return $this->planChannelService->buildPlanData($planInfos, $application, $channels, [], null);
    }
}
