<?php

namespace App\Http\Controllers\BaseControllers;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\LogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function index(Request $request): JsonResponse
    {
        LogService::info('Init Auth', ['payload' => $request->all()]);

        switch (config('app.env')) {
            case 'PRODUCTION':
                $validator = Validator::make($request->all(), [
                    'email' => 'required|email',
                    'password' => 'required|string|min:6',
                    'mfa' => 'required|string|min:4',
                ]);

                if ($validator->fails()) {
                    LogService::error('Auth Validation fail', ['err' => $validator->errors()->all()]);

                    return response()->json(['code' => 422, 'message' => 'Validation failed', 'errors' => $validator->errors()->all()], 422);
                }

                $userToken = $this->authService->login($request->email, $request->password, $request->mfa);
                break;

            default:
                $userToken = $this->authService->devLogin($request->email);
                break;
        }

        if (! $userToken || $userToken < 0) {
            switch ($userToken) {
                case '-1':
                    $msg = 'Email is incorrect';
                    break;
                case '-2':
                    $msg = '2FA is incorrect';
                    break;
                case '-3':
                    $msg = 'Password is incorrect';
                    break;
                default:
                    $msg = 'Fail to authenticate';
                    break;
            }
            LogService::error('Auth fail', ['message' => $msg, 'line' => __LINE__]);

            return response()->toAdmin(['code' => 401, 'message' => $msg], 401);
        }

        LogService::info('Auth Success', []);

        return response()->json(['code' => 200, 'message' => 'Success', 'token' => $userToken], 200);
    }

    public function refreshToken()
    {
        $newToken = $this->authService->refreshToken();

        if (! $newToken) {
            return response()->json(['code' => 401, 'message' => 'Token could not be refreshed'], 401);
        }

        return response()->json(['code' => 200, 'message' => 'Success refresh token', 'token' => $newToken], 200);
    }

    public function logout()
    {
        $this->authService->logout();

        return response()->json(['code' => 200, 'message' => 'Success Logout'], 200);
    }
}
