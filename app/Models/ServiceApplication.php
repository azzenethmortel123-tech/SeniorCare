<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceApplication extends Model
{
    protected $table = 'service_applications';

    protected $fillable = [
        'senior_id',
        'service_id',
        'status',
        'step_status',
        'reject_reason',
        'remarks',
        'requirement_file_path',
        'requirement_file_name',
        'applied_at',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
