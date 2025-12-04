<?php

namespace App\Services\ReviewComment;

use App\Models\EForm\ReviewComment;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 */
class ReviewCommentService
{
    public function getReviewComment($data)
    {
        $appId = $data->applications_id;
        $rcid = $data->rc_id;
        $cat = $data->rc_category ?? null;
        $flag = strtoupper($data->is_deleted ?? 'N');

        if ($flag == 'N') {
            return ReviewComment::forApp($appId, $rcid, $cat)
                ->withTaskRole()
                ->activeParents()
                ->with(['replies' => function ($q) {
                    $q->withTaskRole();
                }])
                ->orderBy('review_comment.created_at', 'desc')
                ->get()
                ->values();
        }

        $deletedParents = ReviewComment::forApp($appId, $rcid, $cat)
            ->withTaskRole()
            ->deletedParents()
            ->with(['allReplies' => function ($q) {
                $q->withTaskRole();
            }, 'allReplies.allReplies' => function ($q) {
                $q->withTaskRole();
            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map->loadDeletedReplies();

        $deletedRepliesStandalone = ReviewComment::forApp($appId, $rcid, $cat)
            ->withTaskRole()
            ->deletedRepliesStandalone()
            ->with(['allReplies' => function ($q) {
                $q->withTaskRole();
            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map->loadDeletedReplies();

        return $deletedParents->concat($deletedRepliesStandalone)->values();

    }

    public function addReviewComment($data)
    {

        $createdBy = auth()->user()->email;

        $qReviewCommentInsert = new ReviewComment;
        $qReviewCommentInsert->applications_id = $data->applications_id;
        $qReviewCommentInsert->rc_category = $data->rc_category;
        $qReviewCommentInsert->rc_parent_id = $data->rc_parent_id;
        $qReviewCommentInsert->comment = $data->comment;
        $qReviewCommentInsert->created_by = $createdBy;
        $qReviewCommentInsert->save();

        return $qReviewCommentInsert->rc_id;
    }

    public function updateReviewComment($data)
    {
        $updatedBy = auth()->user()->email;
        $qReviewCommentUpdate = ReviewComment::where('rc_id', $data->rc_id)->first();
        if ($qReviewCommentUpdate) {
            $updatedArr = [
                'updated_by' => $updatedBy,
            ];
            if (isset($data->comment)) {
                $updatedArr['comment'] = $data->comment;
            }
            if (isset($data->is_deleted)) {
                $updatedArr['is_deleted'] = $data->is_deleted;
            }
            ReviewComment::where('rc_id', $data->rc_id)->update($updatedArr);

            return [
                'applications_id' => $qReviewCommentUpdate->applications_id,
                'rc_id' => $qReviewCommentUpdate->rc_id,
            ];
        }

        return false;
    }

    public function deleteReviewComment($data)
    {
        $deleteBy = auth()->user()->email;
        $qReviewCommentDelete = ReviewComment::where('rc_id', $data->rc_id)->first();
        if ($qReviewCommentDelete) {
            $updatedArr = [
                'is_deleted' => 'Y',
                'updated_by' => $deleteBy,
            ];
            ReviewComment::where('rc_id', $data->rc_id)->update($updatedArr);

            return [
                'applications_id' => $qReviewCommentDelete->applications_id,
                'rc_id' => $qReviewCommentDelete->rc_id,
            ];
        }

        return false;
    }
}
