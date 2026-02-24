<?php

use App\Http\Controllers\Applications\ApplicationController;
use App\Http\Controllers\Applications\BankController;
use App\Http\Controllers\Applications\ChannelController;
use App\Http\Controllers\Applications\DeviceController;
use App\Http\Controllers\Applications\DirectorController;
use App\Http\Controllers\Applications\DocumentInfoController;
use App\Http\Controllers\Applications\StoreChannelController;
use App\Http\Controllers\Applications\StoreController;
use App\Http\Controllers\Applications\VerificationController;
use App\Http\Controllers\BaseControllers\AuthController;
use App\Http\Controllers\ChannelOnBoardController;
use App\Http\Controllers\ChannelSlaController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\ManualChannelTriggerController;
use App\Http\Controllers\ReviewComment\ReviewCommentController;
use App\Http\Controllers\ScreenResultController;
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

            // 1.0 Application
            Route::post('/get_app_list', [ApplicationController::class, 'getApplicationList']);
            Route::get('/get_app_details', [ApplicationController::class, 'getApplicationDetails']);
            Route::put('/update_app_status', [ApplicationController::class, 'updateApplicationStatus']);

            // 2.0 Business Information
            Route::get('/get_app_business_info/{applicationsID}', [ApplicationController::class, 'getApplicationBusinessInfo']);
            Route::put('/update_app_details', [ApplicationController::class, 'updateApplicationBusinessInfo']);

            // 3.0 Stores Information
            Route::get('/get_app_stores_info_list/{applicationsID}', [StoreController::class, 'getApplicationStoresInfoList']);
            Route::put('/update_app_stores_info', [StoreController::class, 'updateApplicationStoresInfo']);

            // 4.0 Device Information
            Route::get('/get_app_device_info/{applicationsID}', [DeviceController::class, 'getApplicationDeviceInfo']);
            Route::put('/update_app_device_info', [DeviceController::class, 'updateApplicationDeviceInfo']);

            // 5.0 Key Contact Person Information
            Route::get('/get_app_key_contact_person_info/{applicationsID}', [ApplicationController::class, 'getApplicationKeyContactPersonInfo']);
            Route::put('/update_app_key_contact_person_info', [ApplicationController::class, 'updateApplicationKeyContactPersonInfo']);

            // 6.0 Director Information
            Route::get('/get_app_director_info/{applicationsID}', [DirectorController::class, 'getApplicationDirectorInfo']);
            Route::put('/update_app_director_info', [DirectorController::class, 'updateApplicationDirectorInfo']);

            // 7.0 Bank Information
            Route::get('/get_app_bank_info/{applicationsID}', [BankController::class, 'getApplicationBankInfo']);
            Route::put('/update_app_bank_info', [BankController::class, 'updateApplicationBankInfo']);

            // 8.0 Renewal Fee Information
            Route::get('/get_app_renewal_fees_info/{applicationsID}', [ApplicationController::class, 'getApplicationRenewalFeesInfo']);
            Route::put('/update_app_renewal_fees_info', [ApplicationController::class, 'updateApplicationRenewalFeesInfo']);

            // 9.0 Channel Information
            Route::get('/get_app_channel_info/{applicationsID}', [ChannelController::class, 'getApplicationChannelInfo']);

            // 10.0 Store Channel Information
            Route::get('/get_app_store_channel_info/{applicationsID}', [StoreChannelController::class, 'getApplicationStoreChannelInfo']);

            // 12.0 TASK
            Route::get('/get_app_task_list', [TaskController::class, 'index']);
            Route::post('/add_app_task', [TaskController::class, 'addAppTask']);
            Route::put('/update_app_task_status', [TaskController::class, 'updateAppTaskStatus']);
            Route::put('/update_app_task_pic', [TaskController::class, 'updateAppTaskPic']);
            Route::get('/get_app_task_by_appID/{applicationsID}', [TaskController::class, 'getAppTaskByAppID']);
            Route::post('/set_final_app_status', [TaskController::class, 'setFinalAppStatus']);

            // 13.0 TASK ASSIGNMENT
            Route::get('/get_ta_setting_details/{taskRoleID}', [TaskController::class, 'getTaSettingDetails']);
            Route::put('/update_auto_assignment', [TaskController::class, 'updateAutoAssignment']);
            Route::put('/update_user_on_duty', [TaskController::class, 'updateUserOnDuty']);
            Route::get('/get_ta_log/{taskRoleID}', [TaskController::class, 'getTaLog']);

            // 15.0 Review Comment
            Route::post('/get_review_comment', [ReviewCommentController::class, 'getReviewComment']);
            Route::post('/add_review_comment', [ReviewCommentController::class, 'addReviewComment']);
            Route::put('/update_app_review_comment', [ReviewCommentController::class, 'updateReviewComment']);
            Route::put('/delete_app_review_comment', [ReviewCommentController::class, 'deleteReviewComment']);

            // 16.0 Screen Result
            Route::get('/get_app_screen_summary/{applicationsID}', [ScreenResultController::class, 'getApplicationScreenSummary']);
            Route::get('/get_world_check_detail/{applicationsID}', [ScreenResultController::class, 'getWorldCheckDetail']);
            Route::get('/get_rso_score_detail/{applicationsID}', [ScreenResultController::class, 'getRsoScoreDetail']);
            Route::get('/get_vmss_score_detail/{applicationsID}', [ScreenResultController::class, 'getVmssScoreDetail']);
            Route::get('/get_vmss_ref_id_options/{applicationsID}', [ScreenResultController::class, 'getVmssRefIdOptions']);
            Route::get('/get_match_score_detail/{applicationsID}', [ScreenResultController::class, 'getMatchScoreDetail']);
            Route::get('/get_bnm_watchlist_detail/{applicationsID}', [ScreenResultController::class, 'getBnmWatchlistDetail']);

            // 17.0 Verification
            Route::get('/get_channel_mdr_settings/{applicationsID}', [VerificationController::class, 'getChannelMdrSettings']);
            Route::post('/update_channel_mdr_settings/{applicationsID}', [VerificationController::class, 'updateChannelMdrSettings']);
            Route::post('/update_channel_account_settings/{applicationsID}', [VerificationController::class, 'updateChannelAccountSettings']);
            Route::post('/get_possible_merchant_ids', [VerificationController::class, 'getPossibleMerchantIds']);
            Route::get('/get_fiuu_terminal_vendors', [VerificationController::class, 'getFiuuTerminalVendors']);
            Route::post('/get_own_terminal_vendors', [VerificationController::class, 'getOwnTerminalVendors']);

            // 19.0 Document Info
            Route::get('/get_app_documents/{applicationsID}', [DocumentInfoController::class, 'getAppDocuments']);
            Route::post('/upload_app_document', [DocumentInfoController::class, 'uploadAppDocument']);
            Route::patch('/delete_app_document/{applicationsID}', [DocumentInfoController::class, 'deleteAppDocument']);
        });

        // channelonboard route
        Route::prefix('channelonboard')->group(function () {
            // 1.0 Channel OnBoard
            Route::middleware(['throttle:60,1'])->group(function () {
                Route::post('/get_bulk_application_submission', [ChannelOnBoardController::class, 'getBulkApplicationSubmission']);
                Route::post('/get_channel_application_list', [ChannelOnBoardController::class, 'getChannelApplicationList']);
                Route::post('/send_urgent_reminder', [ChannelOnBoardController::class, 'sendUrgentReminder']);
                Route::post('/get_resubmit_list', [ChannelOnBoardController::class, 'getResubmitList']);
            });

            // 2.0 Manual Channel Trigger (UAT Testing)
            Route::post('/trigger_channel_submission', [ManualChannelTriggerController::class, 'triggerChannelSubmission']);
            Route::post('/trigger_channel_response', [ManualChannelTriggerController::class, 'triggerChannelResponse']);

            // 3.0 Channel SLA Management
            Route::middleware(['throttle:60,1'])->group(function () {
                Route::get('/get_channel/{parameter?}', [ChannelSlaController::class, 'getChannel']);
                Route::post('/create_sla_reminder', [ChannelSlaController::class, 'create']);
                Route::post('/update_sla_reminder', [ChannelSlaController::class, 'update']);
                Route::post('/delete_sla_reminder', [ChannelSlaController::class, 'delete']);
                Route::get('/get_sla_reminder/{reminder_id}', [ChannelSlaController::class, 'getReminderEmail']);
            });

            // 4.0 Submission Data Export
            Route::middleware(['throttle:60,1'])->group(function () {
                Route::get('/get_submission_data/{submission_batch}', [ChannelOnBoardController::class, 'exportSubmissionData']);
                Route::post('/export_table', [ChannelOnBoardController::class, 'exportTable']);
                Route::post('/export_response_data', [ChannelOnBoardController::class, 'exportResponseData']);
                Route::post('/add_to_resubmit', [ChannelOnBoardController::class, 'addToResubmit']);
                Route::post('/cancel_resubmit', [ChannelOnBoardController::class, 'cancelResubmit']);
            });

            // Must be last - catches all /get_sla_reminder_list/{channel}
            Route::middleware(['throttle:60,1'])->group(function () {
                Route::get('/get_sla_reminder_list/{channel?}', [ChannelSlaController::class, 'getChannelSla']);
            });
        });

    });
});

// FALLBACK ROUTE
Route::fallback([FallbackController::class, 'index']);
