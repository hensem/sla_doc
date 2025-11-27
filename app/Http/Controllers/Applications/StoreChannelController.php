<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Services\LogService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class StoreChannelController extends ApplicationBaseController
{
    public function getApplicationStoreChannelInfo(int $applicationsID)
    {
        LogService::info('getApplicationStoreChannelInfo init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $storeChannelInfo = $this->storeChannelService->getApplicationStoreChannelInfo($applicationsID);

            if (! empty($storeChannelInfo)) {
                LogService::info('getApplicationStoreChannelInfo success', ['applications_id' => $applicationsID, 'channel_count' => count($storeChannelInfo)]);

                return response()->json($storeChannelInfo, 200);
            }

            LogService::warning('No store channel information found', ['applications_id' => $applicationsID]);

            return response()->json([], 200);

        } catch (Exception $e) {
            LogService::error('getApplicationStoreChannelInfo Error', $e->getMessage());

            return response()->json([
                'error' => 'An error occurred while fetching store channel information.',
            ], 500);
        }
    }
}
