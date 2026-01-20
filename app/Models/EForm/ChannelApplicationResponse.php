<?php

namespace App\Models\EForm;

use Illuminate\Database\Eloquent\Model;

class ChannelApplicationResponse extends Model
{
    protected $connection = 'rds_eform';

    protected $table = 'channel_application_response';

    protected $primaryKey = 'response_id';

    public $timestamps = true;

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    protected $fillable = [
        'submission_id',
        'response_message',
        'response_data',
    ];

    /**
     * Relationship to submission
     */
    public function submission()
    {
        return $this->belongsTo(ChannelApplicationSubmission::class, 'submission_id', 'submission_id');
    }
}
