<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivitySummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_type',
        'activity_id',
        'title',
        'activity_date',
        'summary',
        'ended_at',
        'ended_by',
    ];

    protected $casts = [
        'activity_date' => 'date',
        'summary' => 'array',
        'ended_at' => 'datetime',
    ];
}
