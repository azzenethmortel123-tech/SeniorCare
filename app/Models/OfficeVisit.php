<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfficeVisit extends Model
{
    use HasFactory;

    protected $table = 'office_visits';

    protected $fillable = [
        'visitor_type',
        'full_name',
        'contact_number',
        'barangay',
        'organization',
        'purpose',
        'office_service',
        'staff_name',
        'time_in',
        'time_out',
        'status',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'time_in' => 'datetime',
        'time_out' => 'datetime',
    ];
}
