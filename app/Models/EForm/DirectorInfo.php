<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class DirectorInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'director_infos';

    protected $primaryKey = 'director_infos_id';

    public $timestamps = false;

    protected $fillable = [
        'applications_id',
        'director_infos_name',
        'director_infos_nationality',
        'director_types_id',
        'director_infos_nric',
        'director_infos_share',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('notDeleted', function ($query) {
            $query->where('deleted', '0');
        });
    }

    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id', 'applications_id');
    }
}
