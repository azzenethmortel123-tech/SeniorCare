<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $table = 'services';

    protected $fillable = [
        'title',
        'description',
        'target_audience',
        'office',
        'status',
    ];

    public function applications()
    {
        return $this->hasMany(ServiceApplication::class, 'service_id');
    }
}
