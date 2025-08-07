<?php

namespace App\Http\Controllers\UsersRole;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use Exception;
use Illuminate\Http\Request;

class UsersTaskRoleController extends ApplicationBaseController
{
    public function getUsersRoleList(Request $request)
    {
        try {

            $roleId = $request->query('task_role_id');

            $this->logRequest($request, 'Get Users Role List for Task Role ID: '.$roleId);

            $getListUsers = $this->usersTaskRoleService->getListUsers($roleId);

            return response()->json($getListUsers, 200);

        } catch (Exception $e) {
            $this->logError($request, 'Error fetching user roles', [
                'exception' => $e->getMessage(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the user roles.',
            ], 500);
        }

    }
}
