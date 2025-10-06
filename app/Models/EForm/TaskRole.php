<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class TaskRole extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'task_role';

    protected $primaryKey = 'task_role_id';

    public $timestamps = false;

    protected $fillable = [
        'task_role_id',
        'task_role_name',
        'user_role_id',
        'created_at',
        'updated_at',
    ];

    public function task()
    {
        return $this->hasMany(Task::class, 'task_role_id', 'task_role_id');
    }
}
