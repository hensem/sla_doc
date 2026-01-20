<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\TaskBaseController;
use App\Http\Requests\Task\AddTaskRequest;
use App\Http\Requests\Task\SetFinalAppStatusRequest;
use App\Http\Requests\Task\UpdateAppTaskStatusRequest;
use App\Http\Requests\Task\UpdateAutoAssignmentRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateUserOnDutyRequest;
use App\Services\LogService;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;

class TaskController extends TaskBaseController
{
    public function index()
    {
        $listArr = $this->taskService->queryAppTaskListing();

        $resp = [];
        foreach ($listArr ?? [] as $r) {
            $resp[] = [
                'applications_id' => $r->applications_id,
                'task_id' => $r->task_id,
                'task_name' => $r->task_name,
                'app_task_status' => $r->app_task_status,
                'task_role_name' => $r->task_role_name,
                'app_task_pic' => $r->app_task_pic,
                'app_task_assigned_at' => $r->app_task_assigned_at,
                'app_task_completed_at' => $r->app_task_completed_at,
            ];
        }

        return response()->json($resp, 200);
    }

    public function addAppTask(AddTaskRequest $validated)
    {
        LogService::info('addAppTask init', ['request_class' => static::class, 'request' => $validated->all()]);

        try {
            $applicationsID = $this->taskService->createApplicationTask($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('addAppTask success', $resp);

                return response()->toAdmin($resp, 'Success', 200);
            }

            LogService::warning('addAppTask error', []);

            return response()->toAdmin([], 'Action fail', 422);

        } catch (Exception $e) {
            LogService::error('addAppTask Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateAppTaskStatus(UpdateTaskRequest $validated)
    {
        LogService::info('updateAppTaskStatus init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $applicationsID = $this->taskService->updateApplicationTaskStatus($validated);

            if ($applicationsID > 0) {
                $resp = [
                    'applications_id' => $applicationsID,
                ];
                LogService::info('updateAppTaskStatus success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No application task found', []);

            return response()->toAdmin([], 'No Application Task Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateAppTaskStatus Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateAppTaskPic(UpdateAppTaskStatusRequest $validated)
    {
        LogService::info('updateAppTaskPic init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $result = $this->taskService->updateApplicationTaskPIC($validated);

            $errors = collect($result)->where('message', 'No Application Task found')->count();
            $success = collect($result)->where('message', '!=', 'No Application Task found')->count();

            $apiMessage = 'Success updated';
            if ($errors > 0 && $success > 0) {
                $apiMessage = 'PARTIAL Success';
            } elseif ($errors > 0 && $success === 0) {
                $apiMessage = 'No data updated.';
            }

            LogService::info('updateAppTaskPic success', $result);

            return response()->toAdmin($result, $apiMessage, 200);

        } catch (Exception $e) {
            LogService::error('updateAppTaskPic Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log', 500);
        }
    }

    public function getTaSettingDetails($taskRoleID)
    {
        LogService::info('getTaSettingDetails init', ['request_class' => static::class, 'task_role_id' => $taskRoleID]);
        try {
            // $resultArr = $this->taskService->queryTaskAssignmentSettingDetails($taskRoleID);
            $resp = $this->taskService->queryTaSettingDetails($taskRoleID);
            if ($resp && count($resp) > 0) {
                LogService::info('getTaSettingDetails success', $resp);

                return response()->json($resp, 200);
            }

            LogService::warning('No Task Assignment details found', []);

            return response()->json([], 200);

        } catch (Exception $e) {
            LogService::error('getTaSettingDetails Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateAutoAssignment(UpdateAutoAssignmentRequest $validated)
    {
        LogService::info('updateAutoAssignment init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $taskRoleId = $this->taskService->updateAutoAssignVal($validated);

            if ($taskRoleId > 0) {
                $resp = [
                    'task_role_id' => $taskRoleId,
                ];
                LogService::info('updateAutoAssignment success', $resp);

                return response()->toAdmin($resp, 'Success.', 200);
            }

            LogService::warning('No taa_id found', []);

            return response()->toAdmin([], 'No Application Task Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateAutoAssignment Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function updateUserOnDuty(UpdateUserOnDutyRequest $validated)
    {
        LogService::info('updateUserOnDuty init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $resultArr = $this->taskService->updateUserOnDuty($validated);

            if (Arr::accessible($resultArr) && Arr::has($resultArr, ['od_id', 'task_role_id', 'user_id'])) {
                LogService::info('updateUserOnDuty success', $resultArr);

                return response()->toAdmin($resultArr, 'Success.', 200);
            }

            LogService::warning('No od_id found', []);

            return response()->toAdmin([], 'No user on duty Found.', 200);

        } catch (Exception $e) {
            LogService::error('updateUserOnDuty Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function getTaLog($taskRoleID)
    {
        LogService::info('getTaLog init', ['request_class' => static::class, 'task_role_id' => $taskRoleID]);
        try {
            $resultArr = $this->taskService->queryTaskAssignmentLog($taskRoleID);
            if ($resultArr && count($resultArr) > 0) {
                $resp = [
                    'task' => $resultArr,
                ];
                LogService::info('getTaLog success', $resp);

                return response()->json($resp, 200);
            }

            LogService::warning('No Task Assignment Log found', []);

            return response()->json([], 200);

        } catch (Exception $e) {
            LogService::error('getTaLog Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function getAppTaskByAppID($applicationsID)
    {
        LogService::info('getAppTaskByAppID init', ['request_class' => static::class, 'applications_id' => $applicationsID]);
        try {
            $resultArr = $this->taskService->queryAppTaskByAppID($applicationsID);
            if ($resultArr && count($resultArr) > 0) {
                $resp = [];
                foreach ($resultArr ?? [] as $r) {
                    $resp[] = [
                        'applications_id' => $r->applications_id,
                        'task_id' => $r->task_id,
                        'task_name' => $r->task_name,
                        'app_task_status' => $r->app_task_status,
                        'task_role_name' => $r->task_role_name,
                        'app_task_pic' => $r->app_task_pic,
                        'app_task_assigned_at' => $r->app_task_assigned_at,
                        'app_task_completed_at' => $r->app_task_completed_at,
                    ];
                }

                LogService::info('getAppTaskByAppID success', $resp);

                return response()->json($resp, 200);
            }

            LogService::warning('No Application Task by applications_id found', []);

            return response()->json([], 200);

        } catch (Exception $e) {
            LogService::error('getAppTaskByAppID Error', $e->getMessage());

            return response()->toAdmin([], 'Action fail, Please check log.', 500);
        }
    }

    public function setFinalAppStatus(SetFinalAppStatusRequest $validated)
    {
        LogService::info('setFinalAppStatus init', ['request_class' => static::class, 'request' => $validated->all()]);
        try {
            $responseData = $this->taskService->setFinalAppStatus($validated);

            return response()->json($responseData, 200);
        } catch (HttpResponseException $e) {
            LogService::error('setFinalAppStatus domain error', ['exception' => $e->getMessage()]);

            // Return the response from the exception
            return $e->getResponse();
        } catch (Exception $e) {
            LogService::error('setFinalAppStatus unexpected error', ['exception' => $e->getMessage()]);

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'Unexpected error occurred. Please check log.',
                ],
            ], 500);
        }
    }
}
