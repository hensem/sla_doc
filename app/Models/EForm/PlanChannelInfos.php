<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class PlanChannelInfos extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'plan_channel_infos';

    protected $keyType = 'int';

    protected $guarded = [];

    public $timestamps = false;

    public function planInfo()
    {
        return $this->belongsTo(PlanInfos::class, 'plan_infos_id', 'plan_infos_id');
    }
}
