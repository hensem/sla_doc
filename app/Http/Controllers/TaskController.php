<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\TaskBaseController;
use App\Http\Requests\Task\AddTaskRequest;
use App\Http\Requests\Task\UpdateAppTaskStatusRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Services\LogService;
use Exception;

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
}
