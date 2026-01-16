<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class CompileDocInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'compile_doc_infos';

    protected $primaryKey = 'compile_doc_info_id';

    public $timestamps = false;

    protected $fillable = [
        'applications_id',
        'merchantID',
        'updated_at',
    ];

    /**
     * Relationship with Applications
     */
    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }

    /**
     * Scope for active records (not deleted)
     */
    public function scopeActive($query)
    {
        return $query->where('deleted', '0');
    }
}
