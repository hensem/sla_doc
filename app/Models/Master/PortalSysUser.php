<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;
use Tymon\JWTAuth\Contracts\JWTSubject;

class PortalSysUser extends Model implements JWTSubject
{
    protected $connection = 'mysql';

    protected $table = 'sys_user';

    protected $primaryKey = 'uid';

    public $timestamps = false;

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public static function getUser($uid)
    {

        return self::where('uid', $uid)->value('usr_id');

    }
}
