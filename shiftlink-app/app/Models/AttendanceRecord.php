<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'booking_id', 'worker_profile_id', 'employer_id', 'status',
        'planned_start', 'planned_end', 'checked_in_at', 'checked_out_at',
        'check_in_note', 'check_out_note', 'break_minutes', 'recorded_hours',
        'approved_hours', 'approved_by', 'approved_at', 'approval_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'planned_start' => 'datetime',
            'planned_end' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'approved_at' => 'datetime',
            'recorded_hours' => 'float',
            'approved_hours' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class)->latest();
    }

    public function earning(): HasOne
    {
        return $this->hasOne(EarningRecord::class);
    }

    public function costRecord(): HasOne
    {
        return $this->hasOne(EmployerCostRecord::class);
    }

    public function plannedHours(): float
    {
        return round($this->planned_start->diffInMinutes($this->planned_end) / 60, 2);
    }

    /** Recorded clock time less any break, to two decimals. */
    public function computeRecordedHours(): ?float
    {
        if (! $this->checked_in_at || ! $this->checked_out_at) {
            return null;
        }

        $minutes = $this->checked_in_at->diffInMinutes($this->checked_out_at) - $this->break_minutes;

        return round(max(0, $minutes) / 60, 2);
    }

    public function recordedHoursLabel(): string
    {
        return Money::hours($this->recorded_hours);
    }

    public function approvedHoursLabel(): string
    {
        return Money::hours($this->approved_hours);
    }

    public function isApproved(): bool
    {
        return $this->status === AttendanceStatus::Approved;
    }

    public function awaitsApproval(): bool
    {
        return $this->status->isAwaitingEmployer();
    }
}
