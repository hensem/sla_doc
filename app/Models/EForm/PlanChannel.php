<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class PlanChannel extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'plan_channel';

    protected $keyType = 'int';

    protected $guarded = [];

    public $timestamps = false;

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'plan_id');
    }
}
