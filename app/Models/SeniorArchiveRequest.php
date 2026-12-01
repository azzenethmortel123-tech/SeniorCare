<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeniorArchiveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'senior_id',
        'request_type',
        'barangay_id',
        'requested_by',
        'reason',
        'notes',
        'event_date',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'proof_document_path',
        'federation_forwarded_by',
        'federation_forwarded_at',
    ];

    protected $casts = [
        'event_date' => 'date',
        'reviewed_at' => 'datetime',
        'federation_forwarded_at' => 'datetime',
    ];

    public function senior()
    {
        return $this->belongsTo(Senior::class);
    }

    public function barangay()
    {
        return $this->belongsTo(Barangay::class);
    }

    public function requester()
    {
        return $this->belongsTo(Admin::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
