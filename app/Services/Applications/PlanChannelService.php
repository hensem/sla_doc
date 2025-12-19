<?php

namespace App\Services\Applications;

use App\Models\EForm\ChannelOfferMerchantDetails;

/**
 * Service for handling plan and channel information building logic shared between ChannelService and StoreChannelService
 */
class PlanChannelService
{
    private ChannelSettingsService $channelSettings;

    public function __construct(ChannelSettingsService $channelSettings)
    {
        $this->channelSettings = $channelSettings;
    }

    /**
     * Build plan data structure shared between ChannelService and StoreChannelService
     */
    public function buildPlanData($planInfos, $application, $channels, array $channelData, $storeInfo = null): array
    {
        $plans = [];

        foreach ($planInfos as $planInfo) {
            $planChannels = [];
            $curCostsLookup = $planInfo->plan ? $planInfo->plan->planChannels->pluck('cur_cost', 'channel') : collect();

            foreach ($planInfo->planChannelInfos as $channelInfo) {
                $channelOfferDetail = ChannelOfferMerchantDetails::findChannelOfferDetail($channelInfo->channel, $application, $storeInfo);
                $channelDisplayName = $this->channelSettings->parseChannelDisplayName($channelInfo->channel, $channels);
                $channelDataResult = $this->buildChannelDataForPlan($channelInfo, $channelOfferDetail, $channelDisplayName, $channelData, $curCostsLookup);

                $planChannels[] = $channelDataResult;
            }

            if (! empty($planChannels)) {
                $plans[] = [
                    'plan_id' => $planInfo->plan_id,
                    'plan_name' => $planInfo->plan->plan_name ?? null,
                    'plan_infos_id' => $planInfo->plan_infos_id,
                    'settlement_period' => $planInfo->settlement_period ?: ($planInfo->plan->settlement_period ?? 'Default'),
                    'channels' => $planChannels,
                ];
            }
        }

        return $plans;
    }

    /**
     * Build channel data for plan - handles both application and store contexts
     */
    private function buildChannelDataForPlan($channelInfo, $channelOfferDetail, string $channelDisplayName, array $profileChannelData = [], $curCostsLookup = null): array
    {
        $parts = explode('|', $channelInfo->channel);
        $mainChannel = $parts[0];
        $productType = $parts[1] ?? null;

        // Use profile channel data if available (store context), otherwise fall back to plan data
        $rate = $this->calculateValueWithFallback($channelInfo, $mainChannel, $productType, $profileChannelData, $channelOfferDetail, 'rate');
        $cost = $this->calculateValueWithFallback($channelInfo, $mainChannel, $productType, $profileChannelData, $channelOfferDetail, 'cost');

        // cur_cost comes from plan's planChannels, not profile data
        $curCost = $curCostsLookup ? $curCostsLookup[$channelInfo->channel] ?? null : null;

        // Standardized format: use 'new_rate' and 'new_cost' for both contexts, include all fields
        $channelData = [
            'channel' => $channelDisplayName,
            'new_rate' => $rate,
            'new_cost' => $cost,
            'cur_cost' => $curCost,
            'remarks' => $channelInfo->remarks,
            'channel_offer_details_ino' => $channelOfferDetail->channel_offer_details_ino ?? null,
            'channel_enabled' => $channelOfferDetail->channel_enabled ?? null,
            'mdr_charge_type' => $this->getMdrChargeTypeLabel($channelOfferDetail->mdr_charge_type ?? null),
        ];

        // Add old rates/costs if they differ from new ones (for both contexts)
        $channelData['old_rate'] = 0;
        $channelData['old_cost'] = 0;
        if (($channelInfo->rate != '' && $channelInfo->rate != $rate) || ($channelInfo->cost != '' && $channelInfo->cost != $cost)) {
            $channelData['old_rate'] = $channelInfo->rate;
            $channelData['old_cost'] = $channelInfo->cost;
        }

        // Add misc fee data - unserialize, fallback to empty array
        $channelData['misc_fee'] = [];
        if (! empty($channelInfo->misc_fee)) {
            $decoded = unserialize($channelInfo->misc_fee);
            if ($decoded !== false && is_array($decoded)) {
                $channelData['misc_fee'] = $decoded;
            }
        }

        return $channelData;
    }

    /**
     * Calculate value with fallback - uses profile data first, then offer details, then plan data
     */
    private function calculateValueWithFallback($channelInfo, string $mainChannel, $productType, array $profileChannelData, $channelOfferDetail, string $field)
    {
        $currentChannelKey = $mainChannel;
        if ($productType) {
            $currentChannelKey .= '|'.$productType;
        }

        // First priority: profile channel data (for store context)
        $fromProfileData = $profileChannelData[$currentChannelKey][$field] ??
                          ($profileChannelData[$mainChannel][$field] ?? null);

        if (! is_null($fromProfileData) && $fromProfileData !== '') {
            return $fromProfileData;
        }

        // Second priority: channel offer details
        if (isset($channelOfferDetail->$field) && $channelOfferDetail->$field !== '') {
            return $channelOfferDetail->$field;
        }

        // Third priority: plan channel data
        return $channelInfo->$field;
    }

    /**
     * Get the label for MDR charge type
     */
    private function getMdrChargeTypeLabel($mdrChargeType): string
    {
        $mapping = [
            0 => 'Deduct from Bill Amount',
            1 => 'Use monthly billing',
        ];

        return $mapping[$mdrChargeType] ?? '';
    }
}
