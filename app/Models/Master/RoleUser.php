<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class RoleUser extends Model
{
    protected $connection = 'mysql';

    protected $primaryKey = null;

    protected $table = 'role_user';

    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'userID',
        'create_by',
        'create_date',
        'active',

    ];
}
