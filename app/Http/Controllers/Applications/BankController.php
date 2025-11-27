<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateApplicationBankInfoRequest;
use App\Services\LogService;
use Exception;

class BankController extends ApplicationBaseController
{
    public function getApplicationBankInfo($applicationsID)
    {
        LogService::info('getApplicationBankInfo init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $bankInfo = $this->bankService->getApplicationBankInfo($applicationsID);

            if (! empty($bankInfo)) {
                LogService::info('getApplicationBankInfo success', $bankInfo);

                return response()->json($bankInfo, 200);
            }

            LogService::warning('No bank information found', ['applications_id' => $applicationsID]);

            return response()->toAdmin([], 'No Bank Information Found.', 200);

        } catch (Exception $e) {
            LogService::error('getApplicationBankInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateApplicationBankInfo(UpdateApplicationBankInfoRequest $validated)
    {
        LogService::info('updateApplicationBankInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->bankService->updateApplicationBankInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationBankInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found', []);

            return response()->toAdmin([], 'No Application Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateApplicationBankInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
