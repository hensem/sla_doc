<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateApplicationStoreInfoRequest;
use App\Services\LogService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class StoreController extends ApplicationBaseController
{
    public function getApplicationStoresInfoList($applicationsID)
    {
        try {
            LogService::info('getApplicationStoresInfoList init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
            $storesInfo = $this->storeService->getApplicationStoresInfoList($applicationsID);

            if (! empty($storesInfo)) {
                LogService::info('getApplicationStoresInfoList success', $storesInfo);

                return response()->json($storesInfo, 200);
            }

            LogService::warning('No store information found', ['applications_id' => $applicationsID]);

            return response()->toAdmin([], 'No Store Information Found.', 200);

        } catch (Exception $e) {
            LogService::error('getApplicationStoresInfoList Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateApplicationStoresInfo(UpdateApplicationStoreInfoRequest $validated)
    {
        LogService::info('updateApplicationStoresInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->storeService->updateApplicationStoresInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationStoresInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found', []);

            return response()->toAdmin([], 'No Application Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateApplicationStoresInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
