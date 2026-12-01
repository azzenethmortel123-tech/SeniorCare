<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = [
        'senior_id',
        'recipient_role',
        'conversation_type',
        'admin_sender_id',
        'admin_sender_source',
        'admin_recipient_id',
        'admin_recipient_source',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class, 'senior_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class)->orderBy('created_at');
    }

    public function latestMessage()
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }
}
