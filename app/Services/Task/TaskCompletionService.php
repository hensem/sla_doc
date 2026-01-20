<?php

namespace App\Services\Task;

use App\Models\EForm\Applications;
use App\Models\EForm\ApplicationTask;
use App\Models\EForm\Task;
use App\Services\Applications\ApplicationService;
use Carbon\Carbon;

class TaskCompletionService
{
    public function handleTaskCompletion($data, $applicationEcontract, TaskService $taskService)
    {
        $taskHandlers = [
            Task::TASK_REVIEW_APPLICATION_RISK => 'handleReviewApplicationCompletion',
            Task::TASK_REVIEW_APPLICATION_COMPLIANCE => 'handleReviewApplicationCompletion',
            Task::TASK_SET_MDR_SETTING => 'handleMdrAndAccountSettingsCompletion',
            Task::TASK_UPDATE_ACCOUNT_SETTING => 'handleMdrAndAccountSettingsCompletion',
            Task::TASK_RECHECK_MDR_SETTING => 'handleRecheckMdrSettingCompletion',
            Task::TASK_VERIFY_MDR_SETTING => 'handleVerifyMdrSettingCompletion',
        ];

        if (isset($taskHandlers[$data->task_id])) {
            $methodName = $taskHandlers[$data->task_id];
            $this->$methodName($data, $applicationEcontract, $taskService);
        }
    }

    public function handleTaskCancellation($data, TaskService $taskService)
    {
        if ($data->task_id == Task::TASK_VERIFY_MDR_SETTING) {
            $taskService->createApplicationTask((object) [
                'applications_id' => $data->applications_id,
                'task_id' => Task::TASK_RECHECK_MDR_SETTING,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_PENDING,
            ]);
        }
    }

    /**
     * @SuppressWarnings("PMD.UnusedPrivateMethod")
     * @SuppressWarnings("PMD.UnusedFormalParameter")
     */
    private function handleReviewApplicationCompletion($data, $applicationEcontract, TaskService $taskService)
    {
        $hasPendingParentTask = ApplicationTask::where('applications_id', $data->applications_id)
            ->whereIn('task_id', [Task::TASK_REVIEW_APPLICATION_RISK, Task::TASK_REVIEW_APPLICATION_COMPLIANCE])
            ->whereIn('app_task_status', [Task::STATUS_IN_PROGRESS, Task::STATUS_PENDING])
            ->exists();

        if (! $hasPendingParentTask) {
            $taskService->createApplicationTask((object) [
                'applications_id' => $data->applications_id,
                'task_id' => Task::TASK_REQUEST_MANAGEMENT_APPROVAL,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_PENDING,
            ]);
        }
    }

    /**
     * @SuppressWarnings("PMD.UnusedPrivateMethod")
     * @SuppressWarnings("PMD.UnusedFormalParameter")
     */
    private function handleMdrAndAccountSettingsCompletion($data, $applicationEcontract, TaskService $taskService)
    {
        if ($applicationEcontract === 'Y') {
            // For econtract Y, only check task 21 completed
            if ($data->task_id == Task::TASK_UPDATE_ACCOUNT_SETTING && $data->app_task_status === Task::STATUS_COMPLETED) {
                $taskService->createApplicationTask((object) [
                    'applications_id' => $data->applications_id,
                    'task_id' => Task::TASK_MERCHANT_CREATION,
                    'app_task_pic' => '',
                    'app_task_assigned_by' => $taskService->iamUserEmail,
                    'app_task_assigned_at' => Carbon::now(),
                    'app_task_status' => Task::STATUS_PENDING,
                ]);

                app(ApplicationService::class)->updateApplicationStatus((object) [
                    'applications_id' => $data->applications_id,
                    'status' => Applications::STATUS_PROCESSING,
                ]);
            }

            return;
        }

        // For econtract != 'Y', check both 20 and 21 completed
        $hasPendingParentTask = ApplicationTask::where('applications_id', $data->applications_id)
            ->whereIn('task_id', [Task::TASK_SET_MDR_SETTING, Task::TASK_UPDATE_ACCOUNT_SETTING])
            ->whereIn('app_task_status', [Task::STATUS_IN_PROGRESS, Task::STATUS_PENDING])
            ->exists();

        if (! $hasPendingParentTask) {
            $taskService->createApplicationTask((object) [
                'applications_id' => $data->applications_id,
                'task_id' => Task::TASK_VERIFY_MDR_SETTING,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_PENDING,
            ]);
        }
    }

    public function getEcontractValue($applicationsId)
    {
        $application = Applications::where('applications_id', $applicationsId)
            ->select('econtract')
            ->first();

        return $application ? $application->econtract : null;
    }

    /**
     * @SuppressWarnings("PMD.UnusedPrivateMethod")
     * @SuppressWarnings("PMD.UnusedFormalParameter")
     */
    private function handleRecheckMdrSettingCompletion($data, $applicationEcontract, TaskService $taskService)
    {
        $taskService->createApplicationTask((object) [
            'applications_id' => $data->applications_id,
            'task_id' => Task::TASK_VERIFY_MDR_SETTING,
            'app_task_pic' => '',
            'app_task_assigned_by' => $taskService->iamUserEmail,
            'app_task_assigned_at' => Carbon::now(),
            'app_task_status' => Task::STATUS_PENDING,
        ]);
    }

    /**
     * @SuppressWarnings("PMD.UnusedPrivateMethod")
     * @SuppressWarnings("PMD.UnusedFormalParameter")
     */
    private function handleVerifyMdrSettingCompletion($data, $applicationEcontract, TaskService $taskService)
    {
        $taskService->createApplicationTask((object) [
            'applications_id' => $data->applications_id,
            'task_id' => Task::TASK_MERCHANT_CREATION,
            'app_task_pic' => '',
            'app_task_assigned_by' => $taskService->iamUserEmail,
            'app_task_assigned_at' => Carbon::now(),
            'app_task_status' => Task::STATUS_PENDING,
        ]);

        app(ApplicationService::class)->updateApplicationStatus((object) [
            'applications_id' => $data->applications_id,
            'status' => Applications::STATUS_PROCESSING,
        ]);
    }

    /**
     * Set final application status to rejected
     */
    public function setFinalAppStatusRejected($applicationsId, $taskId, TaskService $taskService)
    {
        // Update application_status = "Rejected"
        app(ApplicationService::class)->updateApplicationStatus((object) [
            'applications_id' => $applicationsId,
            'status' => Applications::STATUS_REJECTED,
        ]);

        // If current task_id != 11, create task 11 with "Completed" status
        if ($taskId != Task::TASK_SET_FINAL_APPROVAL_STATUS) {
            $taskService->createApplicationTask((object) [
                'applications_id' => $applicationsId,
                'task_id' => Task::TASK_SET_FINAL_APPROVAL_STATUS,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_completed_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_COMPLETED,
            ]);
        }
    }

    /**
     * Set final application status to approved
     */
    public function setFinalAppStatusApproved($applicationsId, $taskId, TaskService $taskService)
    {
        // Update application_status = "Pending_Verification"
        app(ApplicationService::class)->updateApplicationStatus((object) [
            'applications_id' => $applicationsId,
            'status' => Applications::STATUS_PENDING_VERIFICATION,
        ]);

        // If current task_id != 11, create task 11 with "Completed" status
        if ($taskId != Task::TASK_SET_FINAL_APPROVAL_STATUS) {
            $taskService->createApplicationTask((object) [
                'applications_id' => $applicationsId,
                'task_id' => Task::TASK_SET_FINAL_APPROVAL_STATUS,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_completed_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_COMPLETED,
            ]);
        }

        // Check econtract and create tasks
        $econtract = $this->getEcontractValue($applicationsId);

        if ($econtract !== 'Y') {
            $taskService->createApplicationTask((object) [
                'applications_id' => $applicationsId,
                'task_id' => Task::TASK_SET_MDR_SETTING,
                'app_task_pic' => '',
                'app_task_assigned_by' => $taskService->iamUserEmail,
                'app_task_assigned_at' => Carbon::now(),
                'app_task_status' => Task::STATUS_PENDING,
            ]);
        }

        $taskService->createApplicationTask((object) [
            'applications_id' => $applicationsId,
            'task_id' => Task::TASK_UPDATE_ACCOUNT_SETTING,
            'app_task_pic' => '',
            'app_task_assigned_by' => $taskService->iamUserEmail,
            'app_task_assigned_at' => Carbon::now(),
            'app_task_status' => Task::STATUS_PENDING,
        ]);
    }
}
