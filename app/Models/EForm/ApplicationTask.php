<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicationTask extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'application_task';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'applications_id',
        'task_id',
        'app_task_pic',
        'app_task_assigned_by',
        'app_task_assigned_at',
        'app_task_completed_at',
        'app_task_status',
        'created_at',
        'updated_at',
    ];

    public function task(): HasOne
    {
        return $this->hasOne(Task::class, 'task_id');
    }

    public function application(): HasOne
    {
        return $this->hasOne(Applications::class, 'applications_id');
    }
}
