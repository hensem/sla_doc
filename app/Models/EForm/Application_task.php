<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ApplicationTask extends Model
{
    protected $connection = 'rds_eform';

    protected $primaryKey = null;

    protected $table = 'application_task';

    public $timestamps = false;

    protected $fillable = [
        'applications_id',
        'task_id',
        'app_task_assigned_by',
        'app_task_assigned_at',
        'app_task_completed_at',
        'app_task_status',
        'created_at',

    ];
}
