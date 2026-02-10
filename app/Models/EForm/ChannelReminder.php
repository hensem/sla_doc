<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelReminder extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_reminders';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;
}
