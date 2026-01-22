<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\UpdateAppKeyContactInfoRequest;
use App\Http\Requests\Applications\UpdateApplicationBusinessInfoRequest;
use App\Http\Requests\Applications\UpdateApplicationRenewalFeesInfoRequest;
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

            if (! $getUserRole) {
                return response()->json([
                    'code' => 403,
                    'message' => 'User role not found.',
                ], 403);
            }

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

    public function getApplicationBusinessInfo(Request $request, $applicationsID)
    {
        try {
            $businessInfo = $this->applicationService->getApplicationBusinessInfo($applicationsID);

            return response()->json($businessInfo);
        } catch (Exception $e) {
            $this->logError($request, 'Error fetching application business info', [
                'exception' => $e->getMessage(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the business information.',
            ], 500);
        }
    }

    public function updateApplicationBusinessInfo(UpdateApplicationBusinessInfoRequest $validated)
    {
        LogService::info('updateApplicationBusinessInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->applicationService->updateApplicationBusinessInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationBusinessInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found for business info update', []);

            return response()->toAdmin([], 'No Application Found.', 200);
        } catch (Exception $e) {
            LogService::error('updateApplicationBusinessInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function getApplicationKeyContactPersonInfo($applicationsID)
    {
        try {
            $keyContactPersonInfo = $this->applicationService->getApplicationKeyContactPersonInfo($applicationsID);

            return response()->json($keyContactPersonInfo, 200);
        } catch (Exception $e) {
            LogService::error('getApplicationKeyContactPersonInfo Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the key contact person of applications.',
            ], 500);
        }
    }

    public function updateApplicationKeyContactPersonInfo(UpdateAppKeyContactInfoRequest $validated)
    {
        LogService::info('updateApplicationKeyContactPersonInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->applicationService->updateApplicationKeyContactPersonInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationKeyContactPersonInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found for key contact person info update', []);

            return response()->toAdmin([], 'No Application Found.', 200);
        } catch (Exception $e) {
            LogService::error('updateApplicationKeyContactPersonInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function getApplicationRenewalFeesInfo($applicationsID)
    {
        try {
            $renewalFeesInfo = $this->applicationService->getRenewalFeesInfo($applicationsID);

            return response()->json($renewalFeesInfo);
        } catch (Exception $e) {
            LogService::error('getApplicationRenewalFeesInfo Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the application renewal fees information.',
            ], 500);
        }
    }

    public function updateApplicationRenewalFeesInfo(UpdateApplicationRenewalFeesInfoRequest $validated)
    {
        LogService::info('updateApplicationRenewalFeesInfo init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->applicationService->updateRenewalFeesInfo($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateApplicationRenewalFeesInfo success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application found for application renewal fees info update', []);

            return response()->toAdmin([], 'No Application Found.', 200);
        } catch (Exception $e) {
            LogService::error('updateApplicationRenewalFeesInfo Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }
}
