<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LogService
{
    public static $keyToRemoved = ['password', 'token', 'mfa'];

    public function __construct()
    {
        //
    }

    public static function info($message, array $context = [])
    {
        $context = removeKeysRecursive($context, self::$keyToRemoved);
        Log::channel('api_trace')->info($message, array_merge(['request_id' => app('request_id')], $context));
    }

    public static function error($message, array $context = [])
    {
        $context = removeKeysRecursive($context, self::$keyToRemoved);
        Log::channel('api_trace')->error($message, array_merge(['request_id' => app('request_id')], $context));
    }
}
