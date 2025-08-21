<?php

namespace App\Models\Master;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class IamUser extends Authenticatable implements JWTSubject
{
    protected $connection = 'mysql';

    protected $table = 'iam_user';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $with = ['roleUserList'];

    protected $fillable = [
        'email',
        'password',
        'create_by',
        'lastlogin',
        'create_date',
        'usr_active',
        'change_pass_date',
        'fail_attempt',
        'session_id',
        'mfa_key',
        'country',
    ];

    protected $hidden = [
        'password',
        'create_by',
        'create_date',
        'usr_active',
        'change_pass_date',
        'session_id',
        'mfa_key',
        'fail_attempt',
    ];

    // Required methods
    public function getJWTIdentifier()
    {
        return $this->getKey(); // usually the user ID
    }

    public function getJWTCustomClaims()
    {
        return []; // you can add custom claims here
    }

    public function roleUserList()
    {
        return $this->hasMany(RoleUser::class, 'userID', 'id');
    }
}
