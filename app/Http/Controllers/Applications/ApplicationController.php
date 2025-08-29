<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateApplicationStatusRequest;
use App\Services\LogService;
use Exception;
use Illuminate\Http\Request;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class ApplicationController extends ApplicationBaseController
{
    public function getApplicationList(Request $request)
    {
        try {

            $getUserRole = $this->usersTaskRoleService->getUserRole();

            $getApplicationList = $this->applicationService->getApplicationList($request, $getUserRole);

            return response()->json($getApplicationList);

        } catch (Exception $e) {

            $this->logError($request, 'Error fetching application list', [
                'exception' => $e->getMessage(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the list of applications.',
            ], 500);
        }

    }

    public function getApplicationDetails(Request $request)
    {
        try {

            $getApplicationDetails = $this->applicationService->getApplicationDetails($request);

            return response()->json($getApplicationDetails);

        } catch (Exception $e) {

            $this->logError($request, 'Error fetching application details', [
                'exception' => $e->getMessage(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the details of applications.',
            ], 500);
        }

    }

    public function updateApplicationStatus(UpdateApplicationStatusRequest $validated)
    {
        LogService::info('updateApplicationStatus init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->applicationService->updateApplicationStatus($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationStatus success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found', []);

            return response()->toAdmin([], 'No Application Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateApplicationStatus Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
