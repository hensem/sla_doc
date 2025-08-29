<?php

namespace App\Http\Controllers\BaseControllers;

use App\Http\Controllers\Controller;
use App\Services\Applications\ApplicationService;
use App\Services\LogService;
use App\Services\UsersTaskRoleService;
use Illuminate\Http\Request;

class ApplicationBaseController extends Controller
{
    protected UsersTaskRoleService $usersTaskRoleService;

    protected ApplicationService $applicationService;

    public function __construct(UsersTaskRoleService $usersTaskRoleService, ApplicationService $applicationService)
    {
        $this->usersTaskRoleService = $usersTaskRoleService;
        $this->applicationService = $applicationService;

    }

    protected function logRequest(Request $request, string $message = 'Request Received')
    {
        LogService::info($message, ['payload' => $request->all()]);
    }

    protected function logResponse(string $message, array $data = [])
    {
        LogService::info($message, ['response' => $data]);
    }

    protected function logError(Request $request, string $message, array $context = [])
    {
        LogService::error($message, array_merge(['payload' => $request->all()], $context));
    }
}
