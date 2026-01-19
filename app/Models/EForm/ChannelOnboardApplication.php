<?php

namespace App\Models\EForm;

class ChannelOnboardApplication extends ChannelApplication
{
    protected $appends = ['sla', 'submission_date', 'last_reply_date', 'submission_batch', 'parent_mid', 'company_type'];

    public function application()
    {
        return $this->belongsTo(Applications::class, 'merchantID', 'merchantID');
    }

    public function getSubmissionDateAttribute()
    {
        return $this->submission?->submission_date;
    }

    public function getLastReplyDateAttribute()
    {
        return $this->submission?->last_reply_date;
    }

    public function getSubmissionBatchAttribute()
    {
        return $this->submission?->submission_app_data['batch_number'] ?? null;
    }

    public function getParentMidAttribute()
    {
        return $this->application?->parent;
    }

    public function getCompanyTypeAttribute()
    {
        return $this->application?->companyType?->company_types_title;
    }

    public function getSlaAttribute()
    {
        return $this->submission?->sla;
    }
}
