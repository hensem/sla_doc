<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Model for application_match_infos table
 */
class ApplicationMatchInfo extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'application_match_infos';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'applications_id',
        'name',
        'matched',
        'matched_data',
        'deleted',
        'create_date',
        'modify_date',
    ];

    /**
     * Application relationship
     */
    public function application()
    {
        return $this->belongsTo(Applications::class, 'applications_id');
    }

    /**
     * Apply a global scope to always filter out soft-deleted-like rows.
     */
    protected static function booted()
    {
        static::addGlobalScope('not_deleted', function (Builder $builder) {
            $builder->where('deleted', '0');
        });
    }
}
