<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorHealthProfile extends Model
{
    protected $fillable = [
        'senior_id',
        'blood_type',
        'maintenance_medicines',
        'allergies',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
