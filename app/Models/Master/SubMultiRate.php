<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class SubMultiRate extends Model
{
    protected $connection = 'mysql';

    protected $table = 'onlinepayment2.sub_multi_rate';

    public $timestamps = false;

    protected $primaryKey = 'merID';

    public $incrementing = false;

    protected $fillable = [
        'merID',
        'channel',
        'rate',
        'cost',
        'product_type',
    ];

    public function profile()
    {
        return $this->belongsTo(Profile::class, 'merID', 'merID');
    }
}
