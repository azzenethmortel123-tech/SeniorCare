<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ChatMessage extends Model
{
    public $timestamps = false; // only created_at

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'sender_id',
        'sender_source',
        'body',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /** Display name + role for UI */
    public function senderLabel(): string
    {
        if ($this->sender_type === 'senior') {
            $s = DB::table('seniors')->where('id', $this->sender_id)->first();
            if (!$s) return 'Senior';
            return trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')) . ' · Senior';
        }

        $source = $this->sender_source ?: 'admins';
        $table = $source === 'barangay_admin' ? 'barangay_admin_accounts' : 'admins';
        $a = DB::table($table)->where('id', $this->sender_id)->first();
        if (!$a) return 'Admin';

        $name = $source === 'barangay_admin'
            ? ($a->brgy_staff_name ?? $a->username ?? 'Admin')
            : ($a->full_name ?? $a->username ?? 'Admin');
        $roleMap = [
            'head_admin'     => 'Head Admin',
            'federation_president' => 'Federation President',
            'mswdo_president' => 'MSWDO President',
            'encoder'        => 'Encoder',
            'staff'          => 'Staff',
            'barangay_admin' => 'Barangay Admin',
            'system_admin'   => 'System Admin',
        ];
        $role = $roleMap[$a->role ?? ''] ?? ($a->role ?? 'Admin');

        return $name . ' · ' . $role;
    }
}
