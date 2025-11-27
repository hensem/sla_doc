<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateApplicationDeviceInfoRequest;
use App\Services\LogService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class DeviceController extends ApplicationBaseController
{
    public function getApplicationDeviceInfo($applicationsID)
    {
        LogService::info('getApplicationDeviceInfo init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $deviceInfo = $this->deviceService->getApplicationDeviceInfo($applicationsID);

            if (! empty($deviceInfo)) {
                LogService::info('getApplicationDeviceInfo success', $deviceInfo);

                return response()->json($deviceInfo, 200);
            }

            LogService::warning('No device information found', ['applications_id' => $applicationsID]);

            return response()->toAdmin([], 'No Device Information Found.', 200);

        } catch (Exception $e) {
            LogService::error('getApplicationDeviceInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateApplicationDeviceInfo(UpdateApplicationDeviceInfoRequest $validated)
    {
        LogService::info('updateApplicationDeviceInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->deviceService->updateApplicationDeviceInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationDeviceInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found', []);

            return response()->toAdmin([], 'No Application Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateApplicationDeviceInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
