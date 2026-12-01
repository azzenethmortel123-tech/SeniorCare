<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeniorAssistance extends Model
{
    use HasFactory;

    protected $table = 'senior_assistances';

    protected $fillable = [
        'senior_id','assistance_type',
        'received_gov','received_ngo',
        'needed_gov','needed_ngo'
    ];

    protected $casts = [
        'received_gov' => 'boolean',
        'received_ngo' => 'boolean',
        'needed_gov' => 'boolean',
        'needed_ngo' => 'boolean',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }
}
