<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Builder;

class ChannelApplicationDetailed extends ChannelApplication
{
    /**
     * Scope to eager load all related models for detailed queries.
     */
    public function scopeWithDetailedRelations(Builder $query): Builder
    {
        return $query->with([
            'submission',
            'application.companyType',
        ]);
    }

    /**
     * Relationship to Applications model.
     */
    public function application()
    {
        return $this->belongsTo(Applications::class, 'merchantID', 'merchantID');
    }

    /**
     * Get the submission date from the related submission.
     */
    public function getSubmissionDateAttribute()
    {
        return $this->submission?->submission_date;
    }

    /**
     * Get the last reply date from the related submission.
     */
    public function getLastReplyDateAttribute()
    {
        return $this->submission?->last_reply_date;
    }

    /**
     * Get the submission batch from the related submission.
     */
    public function getSubmissionBatchAttribute()
    {
        return $this->submission_id;
    }

    /**
     * Get the parent MID from the related application.
     */
    public function getParentMidAttribute()
    {
        return $this->application?->parent;
    }

    /**
     * Get the company type from the related application and company type.
     */
    public function getCompanyTypeAttribute()
    {
        return $this->application?->companyType?->company_types_title;
    }

    /**
     * Get the SLA from the related submission.
     */
    public function getSlaAttribute()
    {
        return $this->submission?->sla;
    }

    /**
     * Get the submission status from the related submission.
     */
    public function getSubmissionStatusAttribute()
    {
        return $this->submission?->submission_status;
    }
}
