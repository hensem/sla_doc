<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelApplicationSubmission extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_application_submission';

    protected $primaryKey = 'submission_id';

    public $timestamps = true;

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_PARTIALLY_REPLIED = 'PARTIALLY_REPLIED';

    public const STATUS_REPLIED = 'REPLIED';

    protected $fillable = [
        'channel',
        'country',
        'total_application',
        'total_reply',
        'submission_app_data',
        'submission_date',
        'last_reply_date',
        'submission_status',
        'eform_appid',
    ];

    protected $casts = [
        'submission_date' => 'datetime',
        'last_reply_date' => 'datetime',
        'submission_app_data' => 'array',
        'total_application' => 'integer',
        'total_reply' => 'integer',
    ];

    protected $appends = ['sla'];

    /**
     * Relationship to channel_application via submission_id
     */
    public function channelApplications()
    {
        return $this->hasMany(ChannelApplication::class, 'submission_id', 'submission_id');
    }

    /**
     * Scope for submitted status
     */
    public function scopeSubmitted($query)
    {
        return $query->where('submission_status', self::STATUS_SUBMITTED);
    }

    /**
     * Scope by channel
     */
    public function scopeByChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }

    public function getSlaAttribute(): ?int
    {
        if (! $this->submission_date) {
            return null;
        }

        if ($this->last_reply_date) {
            return (int) floor($this->submission_date->diffInDays($this->last_reply_date, false));
        } else {
            return (int) floor($this->submission_date->diffInDays(\Carbon\Carbon::now(), false));
        }
    }
}
