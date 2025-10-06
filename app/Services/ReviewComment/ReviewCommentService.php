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
                ->activeParents()
                ->with('replies')
                ->orderBy('created_at', 'desc')
                ->get()
                ->values();
        }

        $deletedParents = ReviewComment::forApp($appId, $rcid, $cat)
            ->deletedParents()
            ->with(['allReplies.allReplies'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map->loadDeletedReplies();

        $deletedRepliesStandalone = ReviewComment::forApp($appId, $rcid, $cat)
            ->deletedRepliesStandalone()
            ->with('allReplies')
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

            if (isset($data->comment)) {

                $qReviewCommentUpdate->comment = $data->comment;

            }
            if (isset($data->is_deleted)) {

                $qReviewCommentUpdate->is_deleted = $data->is_deleted;
            }

            $qReviewCommentUpdate->updated_by = $updatedBy;
            $qReviewCommentUpdate->save();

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

            $qReviewCommentDelete->is_deleted = 'Y';
            $qReviewCommentDelete->updated_by = $deleteBy;
            $qReviewCommentDelete->save();

            return [
                'applications_id' => $qReviewCommentDelete->applications_id,
                'rc_id' => $qReviewCommentDelete->rc_id,
            ];
        }

        return false;

    }
}
