<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAdjustment extends Model
{
    public const KIND_CORRECTION_REQUEST = 'correction_request';

    public const KIND_APPROVAL = 'approval';

    public const KIND_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'attendance_record_id', 'requested_by', 'kind', 'reason',
        'previous_values', 'proposed_values', 'status', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_values' => 'array',
            'proposed_values' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
