<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelReminder extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_reminders';

    protected $primaryKey = 'reminder_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'channel',
        'type',
        'reminder_days',
        'status',
        'title',
        'subject',
        'body',
        'modified_by',
        'created_at',
        'updated_at',
    ];
}
