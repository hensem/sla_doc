<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $connection = 'mysql';

    protected $table = 'onlinepayment2.profile';

    public $timestamps = false;

    protected $primaryKey = 'merID';

    public $incrementing = false;

    protected $fillable = [
        'merchantID',
        // add other fields as needed
    ];

    public function multiRates()
    {
        return $this->hasMany(MultiRate::class, 'merID', 'merID');
    }

    public function subMultiRates()
    {
        return $this->hasMany(SubMultiRate::class, 'merID', 'merID');
    }

    /**
     * Get merID by merchantID
     */
    public static function findMerIDByMerchantID(?string $merchantID): ?string
    {
        return static::where('merchantID', $merchantID)->value('merID');
    }

    /**
     * Get profiles with channel rates for store merchant IDs
     */
    public static function getStoreMerchantProfilesWithChannelRates($storeInfos): \Illuminate\Support\Collection
    {
        $merchantIds = $storeInfos->pluck('merchantID')->unique();

        return static::with(['multiRates', 'subMultiRates'])
            ->whereIn('merchantID', $merchantIds)
            ->get()
            ->keyBy('merchantID');
    }
}
