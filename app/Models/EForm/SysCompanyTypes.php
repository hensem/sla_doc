<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class SysCompanyTypes extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'sys_company_types';

    protected $primaryKey = 'company_types_id';

    public $timestamps = false;
}
