<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelApplication extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_application';

    protected $primaryKey = 'ca_id';

    public $timestamps = true;

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = 'updated_at';

    public const STATUS_SUBMITTED = 'Submitted';

    public const STATUS_BANK_PROCESSING = 'Bank_Processing';

    public const STATUS_ONBOARDED = 'Onboarded';

    protected $fillable = [
        'merchantID',
        'ROC',
        'country',
        'channel',
        'type',
        'name',
        'ob_status',
        'eform_appid',
        'channel_add_on_id',
        'fpx_type',
        'mdr_rate',
        'mdr_cost',
        'onflexi',
        'fee_option',
        'request_by',
        'request_date',
        'send_date',
        'import_date',
        'import_by',
        'parent_company_name',
        'submission_id',
    ];

    protected $casts = [
        'mdr_rate' => 'float',
        'mdr_cost' => 'float',
        'request_date' => 'datetime',
        'send_date' => 'datetime',
        'import_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship to Application model
     */
    public function application()
    {
        return $this->belongsTo(Applications::class, 'eform_appid', 'applications_id');
    }

    /**
     * Scope for submitted applications
     */
    public function scopeSubmitted($query)
    {
        return $query->where('ob_status', self::STATUS_SUBMITTED);
    }

    /**
     * Scope for specific channels (MB2U_QRPay)
     */
    public function scopeMaybankQRPay($query)
    {
        return $query->whereIn('channel', ['MB2U_QRPay-Pull', 'MB2U_QRPay-Push']);
    }

    /**
     * Scope by channel
     */
    public function scopeByChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }

    /**
     * Scope by country
     */
    public function scopeByCountry($query, string $country)
    {
        return $query->where('country', $country);
    }

    /**
     * Relationship to ChannelApplicationSubmission
     */
    public function submission()
    {
        return $this->belongsTo(ChannelApplicationSubmission::class, 'submission_id', 'submission_id');
    }

    public function getSlaAttribute()
    {
        if ($this->submission) {
            return $this->submission->sla;
        }

        return null;
    }
}
