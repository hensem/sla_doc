<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applications\GetPossibleMerchantIdsRequest;
use App\Http\Requests\Applications\UpdateChannelMdrSettingsRequest;
use App\Services\Applications\VerificationService;
use App\Services\LogService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class VerificationController extends Controller
{
    protected VerificationService $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    public function getChannelMdrSettings($applicationsID)
    {
        try {
            $channelMdrSettings = $this->verificationService->getChannelMdrSettings($applicationsID);

            return response()->json($channelMdrSettings);
        } catch (Exception $e) {
            LogService::error('getChannelMdrSettings Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the channel MDR settings.',
            ], 500);
        }
    }

    public function updateChannelMdrSettings($applicationsID, UpdateChannelMdrSettingsRequest $validated)
    {
        try {
            $result = $this->verificationService->updateChannelMdrSettings($applicationsID, $validated->all());

            return response()->json(['data' => $result]);
        } catch (Exception $e) {
            LogService::error('updateChannelMdrSettings Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'Failed to update channel MDR settings: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getPossibleMerchantIds(GetPossibleMerchantIdsRequest $validated)
    {
        try {
            $possibleMerchants = $this->verificationService->getPossibleMerchantIds($validated->search_company);

            return response()->json($possibleMerchants);
        } catch (Exception $e) {
            LogService::error('getPossibleMerchantIds Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching possible merchant IDs.',
            ], 500);
        }
    }
}
