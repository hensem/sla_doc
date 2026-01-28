<?php

namespace App\Http\Controllers\BaseControllers;

use App\Http\Controllers\Controller;
use App\Services\Applications\ApplicationService;
use App\Services\Applications\BankService;
use App\Services\Applications\ChannelOnBoardService as ChannelOnBoardSvc;
use App\Services\Applications\ChannelService;
use App\Services\Applications\DeviceService;
use App\Services\Applications\DirectorService;
use App\Services\Applications\StoreChannelService;
use App\Services\Applications\StoreService;
use App\Services\LogService;
use App\Services\UsersTaskRoleService;
use Illuminate\Http\Request;

class ApplicationBaseController extends Controller
{
    protected UsersTaskRoleService $usersTaskRoleService;

    protected ApplicationService $applicationService;

    protected DeviceService $deviceService;

    protected ChannelService $channelService;

    protected BankService $bankService;

    protected DirectorService $directorService;

    protected StoreService $storeService;

    protected StoreChannelService $storeChannelService;

    protected ChannelOnBoardSvc $channelOnBoardSvc;

    public function __construct(
        UsersTaskRoleService $usersTaskRoleService,
        ApplicationService $applicationService,
        DeviceService $deviceService,
        ChannelService $channelService,
        BankService $bankService,
        DirectorService $directorService,
        StoreService $storeService,
        StoreChannelService $storeChannelService,
        ChannelOnBoardSvc $channelOnBoardSvc
    ) {
        $this->usersTaskRoleService = $usersTaskRoleService;
        $this->applicationService = $applicationService;
        $this->deviceService = $deviceService;
        $this->channelService = $channelService;
        $this->bankService = $bankService;
        $this->directorService = $directorService;
        $this->storeService = $storeService;
        $this->storeChannelService = $storeChannelService;
        $this->channelOnBoardSvc = $channelOnBoardSvc;
    }

    protected function logRequest(Request $request, string $message = 'Request Received')
    {
        $user = $request->user();
        $userInfo = $user ? ['id' => $user->id] : null;

        LogService::info($message, [
            'user' => $userInfo,
            'ip_address' => $request->ip(),
            'payload' => $request->all(),
        ]);
    }

    protected function logResponse(string $message, array $data = [])
    {
        $user = auth()->user();
        $userInfo = $user ? ['id' => $user->id] : null;

        LogService::info($message, [
            'user' => $userInfo,
            'response' => $data,
        ]);
    }

    protected function logError(Request $request, string $message, array $context = [])
    {
        LogService::error($message, array_merge(['payload' => $request->all()], $context));
    }
}
