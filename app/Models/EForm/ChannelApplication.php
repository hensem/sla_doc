<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelApplication extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_application';

    protected $primaryKey = 'ca_id';

    public $timestamps = true;

    protected $fillable = [
        'merchantID',
        'ROC',
        'country',
        'channel',
        'type',
        'name',
        'eform_appid',
        'submission_id',
        'fpx_type',
        'mdr_rate',
        'mdr_cost',
        'onflexi',
        'fee_option',
        'request_by',
        'request_date',
        'import_date',
        'import_by',
        'parent_company_name',
    ];

    protected $casts = [
        'request_date' => 'datetime',
        'import_date' => 'datetime',
        'mdr_rate' => 'float',
        'mdr_cost' => 'float',
    ];

    protected $appends = [];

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
