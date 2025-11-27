<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class PlanInfos extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'plan_infos';

    protected $primaryKey = 'plan_infos_id';

    public $timestamps = false;

    protected $fillable = ['plan_id', 'applications_id', 'plan_infos_id'];

    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'plan_id');
    }

    public function planChannelInfos()
    {
        return $this->hasMany(PlanChannelInfos::class, 'plan_infos_id', 'plan_infos_id');
    }
}
