<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class DeviceInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'device_infos';

    protected $primaryKey = 'device_infos_id';

    public $timestamps = false;

    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    public function storeInfo()
    {
        return $this->belongsTo(StoreInfo::class, 'store_infos_id', 'store_infos_id');
    }
}
