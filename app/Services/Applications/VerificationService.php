<?php

namespace App\Services\Applications;

use App\Models\EForm\ChannelOfferMerchantDetails;
use App\Models\EForm\PlanInfos;
use App\Models\Master\Profile;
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
                        $miscFee = json_decode($channelOffer->misc_fee ?? '{}', true);
                        $miscFee = is_array($miscFee) ? $miscFee : [];

                        $channelData = [
                            'channel' => $channel,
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
