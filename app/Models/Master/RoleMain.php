<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class RoleMain extends Model
{
    protected $connection = 'mysql';

    protected $primaryKey = 'role_id';

    protected $table = 'role_main';

    public $timestamps = false;

    protected $hidden = ['role_id'];

    protected $fillable = [
        'role_name',
        'create_by',
        'create_date',
        'active',
        'department',
    ];

    // public function roleUser()
    // {
    //     return $this->belongsTo(RoleUser::class);
    // }
}
