<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $table = 'admins';

    public $timestamps = false;

    protected $fillable = [
        'username', 'full_name', 'password', 'role',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * What to display for "who did this" (approved/rejected/etc).
     * Falls back to username if full_name hasn't been filled in yet.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->username;
    }
}
