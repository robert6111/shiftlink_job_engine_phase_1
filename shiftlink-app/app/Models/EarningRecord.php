<?php

namespace App\Models;

use App\Enums\EarningStatus;
use App\Enums\PayBasis;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracked worker earnings. Phase 1 records what an approved shift is worth.
 * It applies no tax, deduction, overtime, commission or penalty and it does
 * not pay anybody.
 */
class EarningRecord extends Model
{
    protected $fillable = [
        'worker_profile_id', 'booking_id', 'attendance_record_id', 'pay_amount',
        'pay_basis', 'approved_hours', 'gross_amount', 'status', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EarningStatus::class,
            'pay_basis' => PayBasis::class,
            'approved_hours' => 'float',
            'approved_at' => 'datetime',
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
