<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

/**
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
class ReviewComment extends Model
{
    protected $connection = 'rds_eform';

    protected $primaryKey = 'rc_id';

    protected $table = 'review_comment';

    public $timestamps = false;

    protected $fillable = [
        'rc_id',
        'applications_id',
        'rc_category',
        'rc_parent_id',
        'comment',
        'is_deleted',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',

    ];

    public function replies()
    {
        return $this->hasMany(self::class, 'rc_parent_id', 'rc_id')
            ->where('is_deleted', 'N')
            ->orderBy('created_at', 'asc')
            ->with('replies');
    }

    public function allReplies()
    {
        return $this->hasMany(self::class, 'rc_parent_id', 'rc_id')
            ->orderBy('created_at', 'asc')
            ->with('allReplies');
    }

    public function loadDeletedReplies()
    {
        if ($this->relationLoaded('allReplies')) {

            $this->setRelation(
                'replies',
                $this->getRelation('allReplies')->map->loadDeletedReplies()
            );
            $this->unsetRelation('allReplies');
        } else {
            $this->setRelation('replies', collect());
        }

        return $this;
    }

    public function parent()
    {
        return $this->belongsTo(ReviewComment::class, 'rc_parent_id', 'rc_id');
    }

    public function scopeForApp($query, $appId, $rcId = null, $cat = null)
    {
        return $query->where('applications_id', $appId)
            ->when($rcId, fn ($q) => $q->where('rc_id', $rcId))
            ->when($cat, fn ($q) => $q->where('rc_category', $cat));
    }

    public function scopeActiveParents($query)
    {
        return $query->whereNull('rc_parent_id')
            ->where('is_deleted', 'N');
    }

    public function scopeDeletedParents($query)
    {
        return $query->whereNull('rc_parent_id')
            ->whereHas('allReplies')
            ->where('is_deleted', 'Y');
    }

    public function scopeDeletedRepliesStandalone($query)
    {
        return $query->whereNotNull('rc_parent_id')
            ->where('is_deleted', 'Y')
            ->whereHas('parent', fn ($q) => $q->where('is_deleted', 'N'));
    }

    public function scopeWithTaskRole($query)
    {
        return $query->leftJoin('user_on_duty', 'review_comment.created_by', '=', 'user_on_duty.user_id')
            ->leftJoin('task_role', 'user_on_duty.task_role_id', '=', 'task_role.task_role_id')
            ->select('review_comment.*', 'task_role.task_role_name');
    }
}
