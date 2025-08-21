<?php

namespace App\Providers;

use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Response::macro('toAdmin', function ($data = null, $message = 'Success', $code = 200) {
            switch ($code) {
                case '200':
                    $codeText = 'SUCCESS';
                    break;
                case '500':
                    $codeText = 'ERROR';
                default:
                    $codeText = 'FAIL';
                    break;
            }

            if ($code != '200') {
                $message .= ' [request_id: '.app('request_id').']';
            }

            return response()->json([
                'data' => [
                    'code' => $codeText,
                    'message' => $message,
                    'body' => $data,
                ],
            ], $code);
        });
    }
}
