<?php

namespace App\Services;

use App\Models\EForm\ApplicationTask;
use App\Models\EForm\Task;
use App\Models\EForm\TaskAutoAssignment;
use App\Models\EForm\TaskRole;
use App\Models\EForm\UserOnDuty;
use App\Models\Master\IamUser;
use App\Models\Master\RoleUser;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class UsersTaskRoleService
{
    public function getListUsers($roleId)
    {

        try {

            $usersRoleId = TaskRole::where('task_role_id', $roleId)->first('user_role_id');
            $userRoleIds = preg_split('/[,\.\s]+/', $usersRoleId->user_role_id);
            $usersId = RoleUser::whereIn('role_id', $userRoleIds)->where('active', '1')->pluck('userID');
            $users = IamUser::whereIn('id', $usersId)->pluck('email', 'id');

            $formattedUsers = $users->map(function ($email) {
                return ['user_id' => $email];
            })->values();

            return [
                'user' => $formattedUsers,
            ];

        } catch (Exception $e) {

            throw new Exception('Failed to fetch user list from service.');
        }

    }

    public function getUserRole()
    {
        try {

            $userRoleIdArr = collect(auth()->user()->roleUserList)->pluck('role_id');

            return $userRoleIdArr->isNotEmpty() ? TaskRole::where('user_role_id', $userRoleIdArr)->value('task_role_id') : null;

        } catch (Exception $e) {

            throw new Exception('Failed to fetch role from service.');
        }
    }

    private function getLeastLoadedOnDutyUser($taskRoleId)
    {
        $onDutyRecords = UserOnDuty::where('task_role_id', $taskRoleId)
            ->select('user_id', 'on_duty')
            ->get();

        // Build list of users where on_duty = 1
        $onDutyUsers = $onDutyRecords->where('on_duty', '1')->pluck('user_id')->toArray();

        if (empty($onDutyUsers)) {
            // Build list of users where on_duty = 0
            $onDutyUsers = $onDutyRecords->where('on_duty', '0')->pluck('user_id')->toArray();
        }

        // Count active tasks (Pending or In_Progress) for each on-duty user
        $counts = ApplicationTask::select('app_task_pic', DB::raw('count(*) as cnt'))
            ->whereIn('app_task_pic', $onDutyUsers)
            ->whereIn('app_task_status', ['Pending', 'In_Progress'])
            ->groupBy('app_task_pic')
            ->pluck('cnt', 'app_task_pic')
            ->toArray();

        $counts = array_map('intval', $counts);

        // If some users have 0 tasks, they won't be in $counts, so add them
        foreach ($onDutyUsers as $user) {
            if (! isset($counts[$user])) {
                $counts[$user] = 0;
            }
        }

        // If no users are available, return null
        if (empty($counts)) {
            return null;
        }

        // Find the minimum count
        $minCount = min($counts);

        // Get users with the minimum count, sorted by user_id asc
        $leastLoadedUsers = array_keys($counts, $minCount, true);
        sort($leastLoadedUsers);

        // Return the first one (smallest user_id)
        return $leastLoadedUsers[0] ?? null;
    }

    public function getSuggestedTaskPic($applicationsId, $taskId)
    {
        // Get task_role_id from task where task_id = $taskId
        $task = Task::where('task_id', $taskId)->first();
        if (! $task) {
            return null;
        }
        $taskRoleId = $task->task_role_id;

        // Previous user who handled the application for the same task role (most recent)
        $prevUser = ApplicationTask::where('applications_id', $applicationsId)
            ->whereIn('task_id', Task::where('task_role_id', $taskRoleId)->pluck('task_id'))
            ->whereNotNull('app_task_pic')
            ->select('app_task_pic')
            ->first();

        if ($prevUser) {
            return $prevUser->app_task_pic;
        }

        // Check auto assignment for the task role
        $autoAssign = TaskAutoAssignment::where('task_role_id', $taskRoleId)->value('auto_assign');

        if ($autoAssign == '1') {
            return $this->getLeastLoadedOnDutyUser($taskRoleId);
        }

        return null;
    }
}
