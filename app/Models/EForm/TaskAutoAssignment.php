<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class TaskAutoAssignment extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'task_auto_assignment';

    protected $primaryKey = 'taa_id';

    public $timestamps = false;

    protected $fillable = [
        'taa_id',
        'task_role_id',
        'auto_assign',
        'updated_by',
        'updated_at',
    ];
}
