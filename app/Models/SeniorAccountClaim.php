<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorAccountClaim extends Model
{
    protected $fillable = [
        'senior_id',
        'status',
        'matching_method',
        'identity_payload',
        'candidate_ids',
        'request_fingerprint',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'candidate_ids' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
