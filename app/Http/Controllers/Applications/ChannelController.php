<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Services\LogService;
use Exception;

class ChannelController extends ApplicationBaseController
{
    public function getApplicationChannelInfo(int $applicationsID)
    {
        LogService::info('getApplicationChannelInfo init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $channelInfo = $this->channelService->getApplicationChannelInfo($applicationsID);

            if (! empty($channelInfo)) {
                LogService::info('getApplicationChannelInfo success', ['applications_id' => $applicationsID, 'channel_count' => count($channelInfo)]);

                return response()->json($channelInfo, 200);
            }

            LogService::warning('No channel information found', ['applications_id' => $applicationsID]);

            return response()->toAdmin([], 'No Channel Information Found.', 200);

        } catch (Exception $e) {
            LogService::error('getApplicationChannelInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
