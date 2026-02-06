<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelReminder extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_reminders';

    protected $primaryKey = 'id';

    public $timestamps = false;
}
