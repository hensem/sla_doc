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
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    /**
     * Get channel offer detail for a channel and application
     */
    public static function findChannelOfferDetail(string $channel, $application, $storeInfo = null)
    {
        if (empty($application->merchantID)) {
            // Use application-level records (same as original)
            return static::where('applications_id', $application->applications_id)
                ->where('channel', $channel)
                ->orderBy('channel_offer_details_ino', 'desc')
                ->first();
        }

        // Prefer store-specific merchantID if storeInfo provided, fallback to application merchantID
        $merchantIDs = [];
        if ($storeInfo && ! empty($storeInfo->merchantID)) {
            $merchantIDs[] = $storeInfo->merchantID;
        }
        $merchantIDs[] = $application->merchantID;

        // Remove duplicates
        $merchantIDs = array_unique($merchantIDs);

        foreach ($merchantIDs as $merchantID) {
            $result = static::where('merchantID', $merchantID)
                ->where('channel', $channel)
                ->orderByRaw("CASE WHEN channel_enabled = 'Enabled' THEN 0 ELSE 1 END")
                ->orderBy('channel_offer_details_ino', 'desc')
                ->first();
            if ($result) {
                return $result;
            }
        }

        return null;
    }
}
