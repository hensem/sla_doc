<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    // Task ID constants
    public const TASK_APPLICATION_SUBMISSION = 1;

    public const TASK_APPLICATION_SCREENING = 2;

    public const TASK_REVIEW_APPLICATION_UNDERWRITER = 3;

    public const TASK_REVIEW_APPLICATION_RISK = 4;

    public const TASK_REVIEW_APPLICATION_COMPLIANCE = 5;

    public const TASK_REQUEST_MANAGEMENT_APPROVAL = 6;

    public const TASK_REVIEW_APPLICATION_MANAGEMENT = 7;

    public const TASK_RECHECK_REVIEW_APPLICATION_UNDERWRITER = 8;

    public const TASK_RECHECK_REVIEW_APPLICATION_RISK = 9;

    public const TASK_RECHECK_REVIEW_APPLICATION_COMPLIANCE = 10;

    public const TASK_SET_FINAL_APPROVAL_STATUS = 11;

    public const TASK_RFAI_UNDERWRITER = 12;

    public const TASK_RFAI_RISK = 13;

    public const TASK_RFAI_COMPLIANCE = 14;

    public const TASK_FORWARD_RFAI_UNDERWRITER = 15;

    public const TASK_SUBMIT_ADDITIONAL_INFORMATION = 16;

    public const TASK_REVIEW_RFAI_UNDERWRITER = 17;

    public const TASK_REVIEW_RFAI_RISK = 18;

    public const TASK_REVIEW_RFAI_COMPLIANCE = 19;

    public const TASK_SET_MDR_SETTING = 20;

    public const TASK_UPDATE_ACCOUNT_SETTING = 21;

    public const TASK_RECHECK_MDR_SETTING = 22;

    public const TASK_VERIFY_MDR_SETTING = 23;

    public const TASK_PENDING_MERCHANT_RESPONSE_CHANNEL_UPDATE = 24;

    public const TASK_UPDATE_CHANNEL_INFORMATION = 25;

    public const TASK_MERCHANT_CREATION = 26;

    public const TASK_CHANNEL_ENABLEMENT = 27;

    // Task status constants
    public const STATUS_PENDING = 'Pending';

    public const STATUS_IN_PROGRESS = 'In_Progress';

    public const STATUS_COMPLETED = 'Completed';

    public const STATUS_CANCELLED = 'Cancelled';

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
