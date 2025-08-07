<?php

use App\Http\Controllers\BaseControllers\AuthController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\UsersRole\UsersTaskRoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/status', function () {
    return 'OK-API';
});

// Route To Generate JWT Token
Route::post('/authenticate', [AuthController::class, 'index'])->middleware('request.addRequestID');

Route::prefix('application')->middleware(['auth.jwtToken', 'request.addRequestID'])->group(function () {

    // Route To Get List Users by Task Role ID
    Route::get('/get_iamusers_list_by_role', [UsersTaskRoleController::class, 'getUsersRoleList']);
});

// ADMIN API ROUTE
Route::middleware(['auth.jwtToken', 'request.addRequestID'])->group(function () {
    Route::get('/refresh-token', [AuthController::class, 'refreshToken']);

    Route::get('/me', function (Request $request) {
        return response()->json(auth()->user());
    });
});

Route::get('/check', function () {});

// FALLBACK ROUTE
Route::fallback([FallbackController::class, 'index']);
