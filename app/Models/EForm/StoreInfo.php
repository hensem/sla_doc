<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class StoreInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'store_infos';

    protected $primaryKey = 'store_infos_id';

    public $timestamps = false;

    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    public function deviceInfos()
    {
        return $this->hasMany(DeviceInfo::class, 'store_infos_id', 'store_infos_id');
    }

    /**
     * Get active store infos for an application with merchant IDs
     */
    public static function getActiveStoreInfosForApplication(int $applicationsID)
    {
        return static::where('applications_id', $applicationsID)
            ->whereNotNull('merchantID')
            ->get();
    }
}
