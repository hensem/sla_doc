<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class UserOnDuty extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'user_on_duty';

    protected $primaryKey = 'od_id';

    public $timestamps = false;

    protected $fillable = [
        'od_id',
        'user_id',
        'task_role_id',
        'on_duty',
        'updated_by',
        'updated_at',
    ];
}
