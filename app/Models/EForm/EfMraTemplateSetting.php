<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

/**
 * @SuppressWarnings(PHPMD.CamelCasePropertyName)
 */
class EfMraTemplateSetting extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'ef_mratemplatesettings';

    protected $keyType = 'string';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'name',
        'type',
    ];

    public function settings()
    {
        return $this->hasMany(EfMraSetting::class, 'mratemplatesetting_id', 'uuid');
    }
}
