<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class BankInfos extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'bank_infos';

    protected $primaryKey = 'bank_infos_id';

    protected $guarded = [];

    public $timestamps = false;

    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }
}
