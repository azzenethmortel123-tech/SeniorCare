<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorHealthUpdate extends Model
{
    protected $table = 'senior_health_updates';

    public $timestamps = false;

    protected $fillable = [
        'senior_id',
        'quarter',
        'year',
        'weight_kg',
        'height_in',
        'general_condition',
        'notes',
        'submitted_at',
        'annual_income',
        'receives_pension',
        'pension_source',
        'org_affiliated',
        'org_position',
        'medication',
        'other_health_concerns',
        'assistance_received',
        'assistance_needed',
        'review_status',
        'recorded_by_type',
        'recorded_by_id',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
    ];

    protected $casts = [
        'assistance_received' => 'array',
        'assistance_needed' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
    public function illnessSnapshots()
    {
        return $this->hasMany(SeniorHealthUpdateIllness::class, 'health_update_id');
    }
    /**
     * Kasalukuyang quarter base sa buwan ngayon (1-4).
     */
    public static function currentQuarter(): int
    {
        return (int) ceil(now()->month / 3);
    }
}
