<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;

class AddRequestId
{
    public function handle($request, Closure $next)
    {
        $requestId = Str::uuid()->toString();
        $request->headers->set('X-Request-ID', $requestId);
        app()->instance('request_id', $requestId);

        return $next($request);
    }
}
