<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterlistSubmission extends Model
{
    public const STATUSES = [
        'submitted' => 'Submitted',
        'acknowledged' => 'Acknowledged by LGU',
        'returned' => 'Returned for correction',
    ];

    protected $fillable = [
        'reference_no',
        'title',
        'submitted_by',
        'submitted_by_name',
        'submitted_at',
        'filters',
        'senior_count',
        'senior_snapshot',
        'file_path',
        'status',
        'encoder_remarks',
        'lgu_remarks',
        'reviewed_by',
        'reviewed_by_name',
        'reviewed_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'senior_snapshot' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    /** Submission history is always shown newest first. */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('submitted_at')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public static function nextReferenceNo(): string
    {
        $prefix = 'ML-' . now()->format('Ymd') . '-';
        $todayCount = static::where('reference_no', 'like', $prefix . '%')->count();

        return $prefix . str_pad((string) ($todayCount + 1), 3, '0', STR_PAD_LEFT);
    }
}
