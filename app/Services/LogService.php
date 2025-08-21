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

    public static function info($message, $context = [])
    {
        // If $context is a string, wrap it in an array
        if (is_string($context)) {
            $context = ['message_detail' => $context];
        }

        // Ensure it's an array now
        if (! is_array($context)) {
            $context = ['invalid_context_type' => gettype($context)];
        }

        // Optionally clean up unwanted keys
        $context = removeKeysRecursive($context, self::$keyToRemoved ?? []);

        // Merge request ID
        $context = array_merge(['request_id' => app('request_id')], $context);
        // $context = removeKeysRecursive($context, self::$keyToRemoved);
        Log::channel('api_trace')->info($message, array_merge(['request_id' => app('request_id')], $context));
    }

    public static function warning($message, $context = [])
    {
        // If $context is a string, wrap it in an array
        if (is_string($context)) {
            $context = ['message_detail' => $context];
        }

        // Ensure it's an array now
        if (! is_array($context)) {
            $context = ['invalid_context_type' => gettype($context)];
        }

        // Optionally clean up unwanted keys
        $context = removeKeysRecursive($context, self::$keyToRemoved ?? []);

        // Merge request ID
        $context = array_merge(['request_id' => app('request_id')], $context);
        // $context = removeKeysRecursive($context, self::$keyToRemoved);
        Log::channel('api_trace')->warning($message, $context);
    }

    public static function error($message, $context = [])
    {
        // If $context is a string, wrap it in an array
        if (is_string($context)) {
            $context = ['message_detail' => $context];
        }

        // Ensure it's an array now
        if (! is_array($context)) {
            $context = ['invalid_context_type' => gettype($context)];
        }

        // Optionally clean up unwanted keys
        $context = removeKeysRecursive($context, self::$keyToRemoved ?? []);

        // Merge request ID
        $context = array_merge(['request_id' => app('request_id')], $context);
        // $context = removeKeysRecursive($context, self::$keyToRemoved);
        Log::channel('api_trace')->error($message, $context);
    }
}
