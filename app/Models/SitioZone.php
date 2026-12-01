<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SitioZone extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'barangay_id'];

    public function barangay()
    {
        return $this->belongsTo(Barangay::class);
    }

    public function seniors()
    {
        return $this->hasMany(Senior::class);
    }
}
