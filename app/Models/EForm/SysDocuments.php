<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SysDocuments extends Model
{
    use HasFactory;

    protected $connection = 'rds_eform';

    protected $table = 'sys_documents';

    protected $primaryKey = 'documents_id';

    protected $fillable = [
        'documents_title',
        'documents_display_title',
        'documents_display_note',
        'required',
        'obsoleted',
    ];

    public $timestamps = false;
}
