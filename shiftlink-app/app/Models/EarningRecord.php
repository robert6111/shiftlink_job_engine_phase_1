<?php

namespace App\Models;

use App\Enums\EarningStatus;
use App\Enums\PayBasis;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracked worker earnings. An approved shift is recorded at its value, with
 * no tax, deduction, overtime, commission or penalty applied.
 *
 * Where a payout gateway is configured the payout columns record what was
 * instructed, against which provider reference, and when it settled. With no
 * gateway they stay empty and the earning is only ever tracked.
 */
class EarningRecord extends Model
{
    protected $fillable = [
        'worker_profile_id', 'booking_id', 'attendance_record_id', 'pay_amount',
        'pay_basis', 'approved_hours', 'gross_amount', 'status', 'approved_at',
    ];

    // The payout columns are deliberately absent above: they are written by
    // App\Services\Payments\DisbursementService and never mass assigned.

    protected function casts(): array
    {
        return [
            'status' => EarningStatus::class,
            'pay_basis' => PayBasis::class,
            'approved_hours' => 'float',
            'approved_at' => 'datetime',
            'payout_instructed_at' => 'datetime',
            'payout_settled_at' => 'datetime',
        ];
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function rateLabel(): string
    {
        return Money::rate($this->pay_amount, $this->pay_basis);
    }

    public function amountLabel(): string
    {
        return Money::amount($this->gross_amount);
    }
}
