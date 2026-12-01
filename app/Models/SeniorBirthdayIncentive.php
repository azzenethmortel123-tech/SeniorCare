<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeniorBirthdayIncentive extends Model
{
    use HasFactory;

    protected $table = 'senior_birthday_incentives';

    protected $fillable = [
        'senior_id',
        'birthday_date',
        'year',
        'status',
        'incentive_type',
        'proof_document_path',
        'proof_document_name',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'birthday_date' => 'date',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
