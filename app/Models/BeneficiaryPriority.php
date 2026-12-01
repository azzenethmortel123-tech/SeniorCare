<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeneficiaryPriority extends Model
{
    protected $table = 'beneficiary_priorities';

    protected $fillable = [
        'senior_id',
        'program_key',
        'score',
        'priority_band',
        'reasons',
        'missing_data',
        'eligibility_status',
        'eligibility_reasons',
        'data_quality_flags',
        'explanation',
        'rule_version',
        'ruleset_hash',
        'calculated_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reasons' => 'array',
        'missing_data' => 'array',
        'eligibility_reasons' => 'array',
        'data_quality_flags' => 'array',
        'calculated_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
