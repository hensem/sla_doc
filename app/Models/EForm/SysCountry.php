<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class SysCountry extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'sys_country';

    protected $primaryKey = 'country_id';

    public $timestamps = false;
}
