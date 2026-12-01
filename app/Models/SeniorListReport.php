<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeniorListReport extends Model
{
    protected $fillable = [
        'submitted_by',
        'submitted_by_name',
        'title',
        'senior_count',
        'filters',
        'senior_snapshot',
    ];

    protected $casts = [
        'filters' => 'array',
        'senior_snapshot' => 'array',
    ];
}
