<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class TerminalVendor extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'terminal_vendor';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'terminal_vendor_name',
        'deleted',
    ];
}
