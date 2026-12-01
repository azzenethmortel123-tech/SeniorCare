<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorHealthUpdateIllness extends Model
{
    public $timestamps = false;

    protected $table = 'senior_health_update_illnesses';

    protected $fillable = [
        'health_update_id',
        'illness_name',
        'treatment_status',
        'contagious_if_untreated',
        'contagious_note',
        'created_at',
    ];

    protected $casts = [
        'contagious_if_untreated' => 'boolean',
    ];

    public function healthUpdate()
    {
        return $this->belongsTo(SeniorHealthUpdate::class, 'health_update_id');
    }
}
