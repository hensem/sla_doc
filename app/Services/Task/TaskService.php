<?php

namespace App\Services\Task;

use App\Models\EForm\ApplicationTask;

class TaskService
{
    public $iamUserID = '';

    public function __construct()
    {
        $this->iamUserID = auth()->user()->id;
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
        $appTaskAssignedBy = $data->app_task_assigned_by ?? auth()->user()->email;
        $appTaskAssignedAt = $data->app_task_assigned_at ?? date('Y-m-d H:i:s');

        // create
        $qAppTaskInsert = new ApplicationTask;
        $qAppTaskInsert->applications_id = $data->applications_id;
        $qAppTaskInsert->task_id = $data->task_id;
        $qAppTaskInsert->app_task_pic = $data->app_task_pic;
        $qAppTaskInsert->app_task_assigned_bys = $appTaskAssignedBy;
        $qAppTaskInsert->app_task_assigned_at = $appTaskAssignedAt;
        $qAppTaskInsert->app_task_status = $data->app_task_status;
        $qAppTaskInsert->save();

        return $qAppTaskInsert->applications_id;
    }

    public function updateApplicationTaskStatus($data)
    {
        // find
        $qAppTaskUpdt = ApplicationTask::where('applications_id', $data->applications_id)->where('task_id', $data->task_id)->first();

        // update if found data
        if ($qAppTaskUpdt) {
            if ($data->app_task_status == 'Completed') {
                $qAppTaskUpdt->app_task_completed_at = $data->app_task_completed_at ?? date('Y-m-d H:i:s');
            }
            $qAppTaskUpdt->app_task_status = $data->app_task_status;
            $qAppTaskUpdt->save();

            return $qAppTaskUpdt->applications_id;
        }

        return false;
    }

    public function updateApplicationTaskPIC($dataArr)
    {
        $resultArr = [];

        foreach ($dataArr->data ?? [] as $r) {
            $qAppTaskUpdt = ApplicationTask::where('applications_id', $r['applications_id'])->where('task_id', $r['task_id'])->first();

            $rowMessage = 'No Application Task found';

            if ($qAppTaskUpdt) {
                $qAppTaskUpdt->app_task_pic = $r['app_task_pic'];
                $qAppTaskUpdt->app_task_assigned_by = $r['app_task_assigned_by'];
                $qAppTaskUpdt->app_task_assigned_at = $r['app_task_assigned_at'];
                $qAppTaskUpdt->app_task_status = $r['app_task_status'];
                $qAppTaskUpdt->save();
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
}
