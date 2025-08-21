<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class RoleUser extends Model
{
    protected $connection = 'mysql';

    protected $primaryKey = null;

    protected $table = 'role_user';

    public $timestamps = false;

    protected $hidden = ['roleMain'];

    protected $appends = ['role_name'];

    protected $fillable = [
        'role_id',
        'userID',
        'create_by',
        'create_date',
        'active',
    ];

    public function getRoleNameAttribute()
    {
        return $this->roleMain?->role_name;
    }

    public function iamUser()
    {
        return $this->belongsTo(IamUser::class);
    }

    public function roleMain()
    {
        return $this->hasOne(RoleMain::class, 'role_id', 'role_id')->select(['role_id', 'role_name']);
    }
}
