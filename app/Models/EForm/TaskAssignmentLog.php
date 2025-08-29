<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class TaskAssignmentLog extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'task_assignment_log';

    protected $primaryKey = 'tal_id';

    public $timestamps = false;

    protected $fillable = [
        'tal_id',
        'applications_id',
        'task_id',
        'app_task_assigned_to',
        'app_task_assigned_by',
        'app_task_assigned_at',
        'created_at',
    ];
}
