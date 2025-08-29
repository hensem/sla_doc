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
        'user_id',
        'task_role_id',
        'on_duty',
        'updated_by',
        'updated_at',
    ];

    public function applicationTask()
    {
        return $this->hasMany(ApplicationTask::class, 'app_task_pic', 'user_id');
    }
}
