<?php

namespace App\Services\Task;

use App\Models\EForm\Applications;
use App\Models\EForm\ApplicationTask;
use App\Models\EForm\Task;
use App\Models\EForm\TaskAssignmentLog;
use App\Models\EForm\TaskAutoAssignment;
use App\Models\EForm\UserOnDuty;
use App\Services\LogService;
use App\Services\UsersTaskRoleService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class TaskService
{
    public $iamUserID = '';

    public $iamUserEmail = '';

    public function __construct()
    {
        $this->iamUserID = auth()->user()->id;
        $this->iamUserEmail = auth()->user()->email;
    }

    public function queryAppTaskListing()
    {
        $userRoleIdArr = collect(auth()->user()->roleUserList)->pluck('role_id');
        $q = ApplicationTask::select('application_task.*', 'task_role.task_role_name', 'task.task_name')
            ->leftJoin('task', 'application_task.task_id', 'task.task_id')
            ->leftJoin('task_role', 'task.task_role_id', 'task_role.task_role_id')
            ->orderBy('application_task.created_at', 'DESC')
            ->whereIn('task_role.user_role_id', $userRoleIdArr)
            ->get();

        return $q;
    }

    public function createApplicationTask($data)
    {
        // Check for existing pending task with same applications_id and task_id
        $existingPendingTask = ApplicationTask::where('applications_id', $data->applications_id)
            ->where('task_id', $data->task_id)
            ->where('app_task_status', Task::STATUS_PENDING)
            ->exists();

        if ($existingPendingTask) {
            // Prevent duplicate creation of pending tasks
            return null;
        }

        $appTaskAssignedBy = $data->app_task_assigned_by ?? $this->iamUserEmail;
        $appTaskAssignedAt = $data->app_task_assigned_at ?? Carbon::now();

        // Suggest PIC if empty
        $appTaskPic = $data->app_task_pic;
        if (empty($appTaskPic)) {
            $appTaskPic = app(UsersTaskRoleService::class)->getSuggestedTaskPic($data->applications_id, $data->task_id);
        }

        // create
        $qAppTaskInsert = new ApplicationTask;
        $qAppTaskInsert->applications_id = $data->applications_id;
        $qAppTaskInsert->task_id = $data->task_id;
        $qAppTaskInsert->app_task_pic = $appTaskPic;
        $qAppTaskInsert->app_task_assigned_by = $appTaskAssignedBy;
        $qAppTaskInsert->app_task_assigned_at = $appTaskAssignedAt;
        $qAppTaskInsert->app_task_status = $data->app_task_status;
        if ($data->app_task_status === Task::STATUS_COMPLETED) {
            $qAppTaskInsert->app_task_completed_at = $data->app_task_completed_at ?? Carbon::now();
        }
        $qAppTaskInsert->save();

        return $qAppTaskInsert->applications_id;
    }

    public function updateApplicationTaskStatus($data)
    {
        $task = ApplicationTask::where('applications_id', $data->applications_id)
            ->where('task_id', $data->task_id)
            ->whereIn('app_task_status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS]);

        $existingTask = $task->first();
        if (! $existingTask) {
            return null;
        }

        $update = ['app_task_status' => $data->app_task_status];
        if ($data->app_task_status === Task::STATUS_COMPLETED || $data->app_task_status === Task::STATUS_CANCELLED) {
            $update['app_task_completed_at'] = $data->app_task_completed_at ?? Carbon::now();
        }

        $task->update($update);

        $applicationEcontract = app(TaskCompletionService::class)->getEcontractValue($data->applications_id);

        if ($data->app_task_status === Task::STATUS_COMPLETED) {
            app(TaskCompletionService::class)->handleTaskCompletion($data, $applicationEcontract, $this);
        } elseif ($data->app_task_status === Task::STATUS_CANCELLED) {
            app(TaskCompletionService::class)->handleTaskCancellation($data, $this);
        }

        return $existingTask->applications_id;
    }

    public function updateApplicationTaskPIC($dataArr)
    {
        $resultArr = [];
        foreach ($dataArr->data ?? [] as $r) {
            $qAppTaskUpdt = ApplicationTask::where('applications_id', $r['applications_id'])->where('task_id', $r['task_id'])->first();

            $rowMessage = 'No Application Task found';
            if ($qAppTaskUpdt) {
                $updatedArr = [
                    'app_task_pic' => $r['app_task_pic'],
                    'app_task_assigned_by' => $r['app_task_assigned_by'],
                    'app_task_assigned_at' => $r['app_task_assigned_at'],
                    'app_task_status' => $r['app_task_status'],
                ];
                ApplicationTask::where('applications_id', $r['applications_id'])->where('task_id', $r['task_id'])->update($updatedArr);
                $rowMessage = 'Info updated';
            }

            $rowResult = [
                'applications_id' => $r['applications_id'],
                'task_id' => $r['task_id'],
                'message' => $rowMessage,
            ];

            $resultArr[] = $rowResult;
        }

        return $resultArr;
    }

    private function queryTaskAssignmentDetail($taskRoleId = '')
    {
        try {
            $q = TaskAutoAssignment::when($taskRoleId, function ($query, $taskRoleIdVal) {
                return $query->where('task_role_id', $taskRoleIdVal);
            })
                ->first();

            return $q ? $q->toArray() : [];
        } catch (Exception $e) {
            LogService::error('queryTaskAssignmentDetail Error', $e->getMessage());
        }

        return false;
    }

    private function queryUserOnDuty($taskRoleId = '')
    {
        try {
            $q = UserOnDuty::withCount([
                'applicationTask as total_task' => function ($q) {
                    $q->where(function ($q) {
                        $q->whereNull('app_task_completed_at')
                            ->orWhere('app_task_completed_at', '0000-00-00 00:00:00');
                    });
                },
            ])
                ->when($taskRoleId > 0, function ($query) use ($taskRoleId) {
                    return $query->where('task_role_id', $taskRoleId);
                })
                ->get();

            return $q->isEmpty() ? [] : $q->toArray();
        } catch (Exception $e) {
            LogService::error('queryUserOnDuty Error', $e->getMessage());
        }

        return false;
    }

    public function queryTaSettingDetails($taskRoleId = '')
    {
        if ($taskRoleId == '') {
            return false;
        }

        $taskAssingmentArr = $this->queryTaskAssignmentDetail($taskRoleId);
        $userOnDutyArr = $this->queryUserOnDuty($taskRoleId);

        // massage data
        if (Arr::accessible($taskAssingmentArr) && Arr::has($taskAssingmentArr, ['taa_id', 'task_role_id', 'auto_assign'])) {
            $result = [
                'auto_assign' => [
                    'taa_id' => $taskAssingmentArr['taa_id'],
                    'task_role_id' => $taskAssingmentArr['task_role_id'],
                    'value' => $taskAssingmentArr['auto_assign'],
                ],
            ];

            if (Arr::accessible($userOnDutyArr) && count($userOnDutyArr) > 0) {
                $result['user'] = collect($userOnDutyArr)->map(function ($item) {
                    return collect($item)
                        ->only(['od_id', 'on_duty', 'user_id', 'total_task'])
                        ->merge(['usr_fullname' => $item['user_id']])
                        ->toArray();
                })->toArray();
            }

            return $result;
        }

        return false;
    }

    public function updateAutoAssignVal($data)
    {
        // find
        $qTaskAutoAssign = TaskAutoAssignment::where('taa_id', $data->taa_id)->first();

        // update if found data
        if ($qTaskAutoAssign) {
            $updatedArr = [
                'auto_assign' => $data->auto_assign,
                'updated_by' => $this->iamUserEmail,
                'updated_at' => Carbon::now(),
            ];
            TaskAutoAssignment::where('taa_id', $data->taa_id)->update($updatedArr);

            return $qTaskAutoAssign->task_role_id;
        }

        return false;
    }

    public function updateUserOnDuty($data)
    {
        // find
        $qUserOnDuty = UserOnDuty::where('od_id', $data->od_id)->first();

        // update if found data
        if ($qUserOnDuty) {
            $updatedArr = [
                'on_duty' => $data->on_duty,
                'updated_by' => $this->iamUserID,
                'updated_at' => Carbon::now(),
            ];
            UserOnDuty::where('od_id', $data->od_id)->update($updatedArr);

            return ['od_id' => $qUserOnDuty->od_id, 'task_role_id' => $qUserOnDuty->task_role_id, 'user_id' => $qUserOnDuty->user_id];
        }

        return false;
    }

    public function queryTaskAssignmentLog($taskRoleId = '')
    {
        $q = TaskAssignmentLog::leftJoin('task', 'task.task_id', 'task_assignment_log.task_id')
            ->when($taskRoleId, function ($query, $taskRoleIdVal) {
                return $query->where('task.task_role_id', $taskRoleIdVal);
            })
            ->select('task_assignment_log.tal_id', 'task_assignment_log.applications_id', 'task_assignment_log.task_id', 'task_assignment_log.app_task_assigned_to', 'task_assignment_log.app_task_assigned_by', 'task_assignment_log.app_task_assigned_at')
            ->get()->toArray();

        return $q;
    }

    public function queryAppTaskByAppID($applicationsID = '')
    {
        $q = ApplicationTask::select('application_task.*', 'task_role.task_role_name', 'task.task_name')
            ->leftJoin('task', 'application_task.task_id', 'task.task_id')
            ->leftJoin('task_role', 'task.task_role_id', 'task_role.task_role_id')
            ->when($applicationsID, function ($query, $applicationsIDVal) {
                return $query->where('applications_id', $applicationsIDVal);
            })
            ->orderBy('application_task.created_at', 'DESC')
            ->get();

        return $q;
    }

    public function setFinalAppStatus($data)
    {
        $applicationsId = $data->application_id;
        $approvalStatus = $data->approval_status;

        // Wrap multi-step operations in database transaction with pessimistic locking
        return DB::transaction(function () use ($applicationsId, $approvalStatus) {
            // Verify application exists and lock for update
            $application = Applications::where('applications_id', $applicationsId)->where('application_status', Applications::STATUS_PENDING_APPROVAL)->lockForUpdate()->first();
            if (! $application) {
                throw new HttpResponseException(response()->toAdmin(['message' => 'Application not found'], 'Not Found', 404));
            }

            // Find current task in progress with task_id 3 or 11 and lock for update
            $currentTask = ApplicationTask::where('applications_id', $applicationsId)
                ->where('app_task_status', Task::STATUS_IN_PROGRESS)
                ->whereIn('task_id', [Task::TASK_REVIEW_APPLICATION_UNDERWRITER, Task::TASK_SET_FINAL_APPROVAL_STATUS])
                ->lockForUpdate()
                ->first();

            if (! $currentTask) {
                throw new HttpResponseException(response()->toAdmin(['message' => 'No valid in-progress task found'], 'Conflict', 409));
            }

            $taskId = $currentTask->task_id;

            // Complete current task
            $this->updateApplicationTaskStatus((object) [
                'applications_id' => $applicationsId,
                'task_id' => $taskId,
                'app_task_completed_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_COMPLETED,
            ]);

            // Handle approval status logic
            if ($approvalStatus === 'reject') {
                app(TaskCompletionService::class)->setFinalAppStatusRejected($applicationsId, $taskId, $this);
            }
            if ($approvalStatus === 'approve') {
                app(TaskCompletionService::class)->setFinalAppStatusApproved($applicationsId, $taskId, $this);
            }
            if ($approvalStatus !== 'reject' && $approvalStatus !== 'approve') {
                throw new HttpResponseException(response()->toAdmin(['message' => 'Invalid approval_status value: '.$approvalStatus], 'Unprocessable Entity', 422));
            }

            return [
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'Success.',
                    'body' => [
                        'applications_id' => $applicationsId,
                    ],
                ],
            ];
        });
    }
}
