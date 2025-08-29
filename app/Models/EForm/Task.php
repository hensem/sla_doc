<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'task';

    protected $primaryKey = 'task_id';

    public $timestamps = false;

    protected $fillable = [
        'task_name',
        'task_role_id',
        'def_sla_days',
        'created_at',
        'updated_at',
    ];

    public function taskRole()
    {
        return $this->belongsTo(TaskRole::class, 'task_role_id');
    }
}
