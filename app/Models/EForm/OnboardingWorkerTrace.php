<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class OnboardingWorkerTrace extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'onboarding_worker_trace';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'AppID',
        'merchantID',
        'Channel',
        'failed_remark',
        'OnboardType',
        'ManualOnboardStatus',
        'SubmerCfg',
        'MDR',
        'SubMDR',
        'Settlement',
        'Enable',
        'is_MerchantNotify',
    ];
}
