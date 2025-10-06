<?php

namespace App\Http\Controllers\ReviewComment;

use App\Http\Controllers\BaseControllers\ReviewCommentBaseController;
use App\Http\Requests\ReviewComment\AddReviewCommentRequest;
use App\Http\Requests\ReviewComment\DeleteReviewCommentRequest;
use App\Http\Requests\ReviewComment\GetReviewCommentRequest;
use App\Http\Requests\ReviewComment\UpdateReviewCommentRequest;
use App\Services\LogService;
use Exception;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class ReviewCommentController extends ReviewCommentBaseController
{
    public function getReviewComment(GetReviewCommentRequest $validated)
    {

        LogService::info('getReviewComment init', ['request_class' => static::class, 'request' => $validated->all()]);

        try {

            $comments = $this->reviewCommentService->getReviewComment($validated);

            LogService::info('getReviewComment success', $comments);

            return response()->toAdmin($comments, 'Success', 200);

        } catch (Exception $e) {

            LogService::error('getReviewComment Error', $e->getMessage());

            return response()->toAdmin([], 'getComment, Please check log.', 500);

        }

    }

    public function addReviewComment(AddReviewCommentRequest $validated)
    {

        LogService::info('AddReviewComment init', ['request_class' => static::class, 'request' => $validated->all()]);

        try {

            $addComments = $this->reviewCommentService->addReviewComment($validated);

            if ($addComments > 0) {

                $resp = [
                    'applications_id' => $validated->applications_id,
                    'rc_id' => $addComments,
                ];

                LogService::info('addReviewComment success', $resp);

                return response()->toAdmin($resp, 'Success', 200);
            }

            LogService::warning('addReviewComment error', []);

            return response()->toAdmin([], 'Action fail', 422);

        } catch (Exception $e) {

            LogService::error('addReviewComment Error', $e->getMessage());

            return response()->toAdmin([], 'addComment Error, Please check log.', 500);

        }

    }

    public function updateReviewComment(UpdateReviewCommentRequest $validated)
    {

        LogService::info('UpdateReviewComment init', ['request_class' => static::class, 'request' => $validated->all()]);

        try {

            $updateComments = $this->reviewCommentService->updateReviewComment($validated);

            if ($updateComments !== false) {

                LogService::info('updateReviewComment success', $updateComments);

                return response()->toAdmin($updateComments, 'Success', 200);
            }

            LogService::warning('updateReviewComment error', []);

            return response()->toAdmin([], 'Comment cannot be updated.', 200);

        } catch (Exception $e) {

            LogService::error('updateReviewComment Error', $e->getMessage());

            return response()->toAdmin([], 'updateComment Error, Please check log.', 500);

        }

    }

    public function deleteReviewComment(DeleteReviewCommentRequest $validated)
    {

        LogService::info('DeleteReviewComment init', ['request_class' => static::class, 'request' => $validated->all()]);

        try {

            $deleteComments = $this->reviewCommentService->deleteReviewComment($validated);

            if ($deleteComments !== false) {

                LogService::info('deleteReviewComment success', $deleteComments);

                return response()->toAdmin($deleteComments, 'Success', 200);
            }

            LogService::warning('deleteReviewComment error', []);

            return response()->toAdmin([], 'No Review Comment Found.', 200);

        } catch (Exception $e) {

            LogService::error('deleteReviewComment Error', $e->getMessage());

            return response()->toAdmin([], 'deleteComment Error, Please check log.', 500);

        }

    }
}
