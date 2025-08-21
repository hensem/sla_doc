<?php

namespace App\Http\Middleware;

use App\Services\LogService;
use Closure;
use Exception;
use Illuminate\Support\Facades\Cache;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class CheckJwtToken
{
    public function handle($request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $token = JWTAuth::getToken()->get();

            if (! $user) {
                return response()->json(['code' => '401', 'error' => 'User not found'], 401);
            }

            $cachedToken = Cache::get('jwt_token:'.$user->id);

            // Check if token in request matches cached token
            if ($token !== $cachedToken) {
                LogService::error('Token Mismatch', [$token, $cachedToken]);

                return response()->json(['code' => '401', 'error' => 'Unauthenticated'], 401);
            }
        } catch (TokenExpiredException $e) {
            LogService::error('Token TokenExpiredException', $e->getMessage());

            return response()->json(['code' => '401', 'error' => 'Token expired'], 401);
        } catch (TokenInvalidException $e) {
            LogService::error('Token TokenInvalidException', $e->getMessage());

            return response()->json(['code' => '401', 'error' => 'Unauthenticated'], 401);
        } catch (Exception $e) {
            LogService::error('Token Exception', $e->getMessage());

            return response()->json(['code' => '401', 'error' => 'Unauthenticated'], 401);
        }

        return $next($request);
    }
}
