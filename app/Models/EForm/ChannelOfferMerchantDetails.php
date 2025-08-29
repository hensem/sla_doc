<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelOfferMerchantDetails extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_offer_merchant_details';

    protected $primaryKey = ['channel_offer_details_ino', 'merchantID', 'channel'];

    public $incrementing = false;

    protected $guarded = [];

    public $timestamps = false;

    public function getKeyName()
    {
        return $this->primaryKey[0];
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'applications_id', 'applications_id');
    }
}
