<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barangay extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function seniors()
    {
        return $this->hasMany(Senior::class);
    }

    public function sitiosZones()
    {
        return $this->hasMany(SitioZone::class);
    }
}
