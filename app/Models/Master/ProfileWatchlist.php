<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class ProfileWatchlist extends Model
{
    protected $connection = 'rds_master';

    protected $table = 'profile_watchlist';

    public $timestamps = false; // Assuming no timestamps

    protected $fillable = ['value', 'tag'];
}
