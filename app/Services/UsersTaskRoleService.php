<?php

namespace App\Services;

use App\Models\EForm\TaskRole;
use App\Models\Master\IamUser;
use App\Models\Master\RoleUser;
use Exception;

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

            return TaskRole::where('user_role_id', $userRoleIdArr)->value('task_role_id');

        } catch (Exception $e) {

            throw new Exception('Failed to fetch role from service.');
        }
    }
}
