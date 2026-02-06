<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channels';

    protected $primaryKey = 'id';

    public $timestamps = false;

    /**
     * Relationship to channel_pics
     */
    public function channelPics()
    {
        return $this->hasMany(ChannelPic::class, 'channel_id', 'id');
    }
}
