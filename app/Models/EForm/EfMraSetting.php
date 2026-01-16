<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

/**
 * @SuppressWarnings(PHPMD.CamelCasePropertyName)
 */
class EfMraSetting extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'ef_mrasettings';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'merchantID',
        'region',
        'mratemplatesetting_id',
        'selected_values',
    ];

    public function templateSetting()
    {
        return $this->belongsTo(EfMraTemplateSetting::class, 'mratemplatesetting_id', 'uuid');
    }
}
