<?php

use App\Http\Controllers\Applications\ApplicationController;
use App\Http\Controllers\BaseControllers\AuthController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\ReviewComment\ReviewCommentController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UsersRole\UsersTaskRoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/status', function () {
    return 'OK-API';
});

/*
* Middleware
* request.addRequestID : to add unique Request ID in log stream for every api request
* auth.jwtToken : api required bearer token
*/

Route::middleware(['request.addRequestID'])->group(function () {
    // LOGIN / API AUTH / GENERATE BEARER TOKEN
    Route::post('/authenticate', [AuthController::class, 'index']);

    // REQUIRED AUTH TOKEN
    Route::middleware(['auth.jwtToken'])->group(function () {

        // REFRESH TOKEN
        Route::get('/refresh-token', [AuthController::class, 'refreshToken']);

        // LOGOUT / INVALIDATE TOKEN
        Route::get('/logout', [AuthController::class, 'logout']);

        // WHO AM I
        Route::get('/me', function (Request $request) {
            return response()->json(auth()->user());
        });

        // application route
        Route::prefix('application')->group(function () {

            // Route To Get List Users by Task Role ID
            Route::get('/get_iamusers_list_by_role', [UsersTaskRoleController::class, 'getUsersRoleList']);

            // Application
            Route::post('/get_app_list', [ApplicationController::class, 'getApplicationList']);
            Route::get('/get_app_details', [ApplicationController::class, 'getApplicationDetails']);
            Route::put('/update_app_status', [ApplicationController::class, 'updateApplicationStatus']);

            // Review Comment
            Route::post('/get_review_comment', [ReviewCommentController::class, 'getReviewComment']);
            Route::post('/add_review_comment', [ReviewCommentController::class, 'addReviewComment']);
            Route::put('/update_app_review_comment', [ReviewCommentController::class, 'updateReviewComment']);
            Route::put('/delete_app_review_comment', [ReviewCommentController::class, 'deleteReviewComment']);

            // TASK
            Route::get('/get_app_task_list', [TaskController::class, 'index']);
            Route::post('/add_app_task', [TaskController::class, 'addAppTask']);
            Route::put('/update_app_task_status', [TaskController::class, 'updateAppTaskStatus']);
            Route::put('/update_app_task_pic', [TaskController::class, 'updateAppTaskPic']);
            Route::get('/get_app_task_by_appID/{applicationsID}', [TaskController::class, 'getAppTaskByAppID']);

            // TASK ASSIGNMENT
            Route::get('/get_ta_setting_details/{taskRoleID}', [TaskController::class, 'getTaSettingDetails']);
            Route::put('/update_auto_assignment', [TaskController::class, 'updateAutoAssignment']);
            Route::put('/update_user_on_duty', [TaskController::class, 'updateUserOnDuty']);
            Route::get('/get_ta_log/{taskRoleID}', [TaskController::class, 'getTaLog']);

        });
    });
});

// FALLBACK ROUTE
Route::fallback([FallbackController::class, 'index']);
