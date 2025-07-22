<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class CheckJwtToken
{
    public function handle($request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (! $user) {
                return response()->json(['code' => '401', 'error' => 'User not found'], 401);
            }
        } catch (TokenExpiredException $e) {
            return response()->json(['code' => '401', 'error' => 'Token expired'], 401);
        } catch (TokenInvalidException $e) {
            return response()->json(['code' => '401', 'error' => 'Unauthenticated'], 401);
        } catch (Exception $e) {
            return response()->json(['code' => '401', 'error' => 'Unauthenticated'], 401);
        }

        return $next($request);
    }
}
