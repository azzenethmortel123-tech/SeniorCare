<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeniorStatusLog extends Model
{
    use HasFactory;

    protected $table = 'senior_status_logs';

    // Table only has created_at (no updated_at column)
    public $timestamps = false;

    protected $fillable = [
        'senior_id',
        'old_status',
        'new_status',
        'reason',
        'changed_by',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'changed_by');
    }
}
