<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'plan';

    protected $primaryKey = 'plan_id';

    public $timestamps = false;

    protected $fillable = [
        'plan_type',
        'plan_name',
        'plan_display_name',
        'plan_description',
        'plan_sales_pic',
        'plan_user_id',
        'is_booster',
        'plan_entity_type',
        'plan_device_type',
        'plan_country_included',
        'plan_country_excluded',
        'plan_business_type_included',
        'plan_business_type_excluded',
        'plan_sign_up_fee',
        'plan_maintenance_fee',
        'settlement_period',
        'deleted',
    ];

    public function planInfos()
    {
        return $this->hasMany(PlanInfos::class, 'plan_id', 'plan_id');
    }

    public function planChannels()
    {
        return $this->hasMany(PlanChannel::class, 'plan_id', 'plan_id');
    }
}
