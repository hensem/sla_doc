<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;
use Tymon\JWTAuth\Contracts\JWTSubject;

class SysUser extends Model implements JWTSubject
{
    protected $connection = 'rds_eform';

    protected $table = 'sys_user';

    protected $primaryKey = 'uid';

    public $timestamps = false;

    protected $fillable = [
        'special',
    ];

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

        return self::where('uid', $uid)->value('user_id');

    }
}
