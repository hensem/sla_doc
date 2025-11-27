<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateApplicationDirectorInfoRequest;
use App\Services\LogService;
use Exception;

class DirectorController extends ApplicationBaseController
{
    public function getApplicationDirectorInfo($applicationsID)
    {
        LogService::info('getApplicationDirectorInfo init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $directorInfo = $this->directorService->getApplicationDirectorInfo($applicationsID);

            if (! empty($directorInfo)) {
                LogService::info('getApplicationDirectorInfo success', reset($directorInfo));

                return response()->json($directorInfo, 200);
            }

            LogService::warning('No director information found', ['applications_id' => $applicationsID]);

            return response()->toAdmin([], 'No Director Information Found.', 200);

        } catch (Exception $e) {
            LogService::error('getApplicationDirectorInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateApplicationDirectorInfo(UpdateApplicationDirectorInfoRequest $validated)
    {
        LogService::info('updateApplicationDirectorInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->directorService->updateApplicationDirectorInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationDirectorInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found', []);

            return response()->toAdmin([], 'No Application Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateApplicationDirectorInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
