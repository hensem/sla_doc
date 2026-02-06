<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelPic extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_pics';

    protected $primaryKey = 'id';

    public $timestamps = false;

    /**
     * Relationship to channel
     */
    public function channel()
    {
        return $this->belongsTo(Channel::class, 'channel_id', 'id');
    }
}
