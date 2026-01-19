<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelApplicationSubmission extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_application_submission';

    protected $primaryKey = 'submission_id';

    public $timestamps = true;

    protected $fillable = [
        'channel',
        'country',
        'total_application',
        'total_reply',
        'submission_app_data',
        'submission_date',
        'last_reply_date',
        'submission_status',
    ];

    protected $casts = [
        'submission_date' => 'datetime',
        'last_reply_date' => 'datetime',
        'submission_app_data' => 'array',
    ];

    protected $appends = ['sla'];

    public function getSlaAttribute(): ?int
    {
        if (! $this->submission_date || ! $this->last_reply_date) {
            return null;
        }

        return (int) floor($this->submission_date->diffInDays($this->last_reply_date, false));
    }
}
