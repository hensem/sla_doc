<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class DocumentInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'document_infos';

    protected $primaryKey = 'document_infos_id';

    public $timestamps = false;

    protected $fillable = [
        'applications_id',
        'document_type_id',
        'create_date',
        'modify_date',
        'document_file_name',
        'document_file_type',
        'document_file_size',
        'store_infos_id',
        'RAMCI_request_date',
        'RAMCI_request_by',
        'RAMCI_request_type',
        'RAMCI_token1',
        'RAMCI_token2',
        'RAMCI_group',
        'RAMCI_generate_date',
        'ACRA_result',
        'ACRA_request_date',
        'ACRA_request_by',
        'deleted',
    ];

    /**
     * Relationship with Applications
     */
    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    /**
     * Relationship with SysDocuments
     */
    public function sysDocument()
    {
        return $this->belongsTo(SysDocuments::class, 'document_type_id', 'documents_id');
    }
}
