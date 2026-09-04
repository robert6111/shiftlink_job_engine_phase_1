<?php

namespace App\Models;

use App\Enums\CostStatus;
use App\Enums\PayBasis;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerCostRecord extends Model
{
    protected $fillable = [
        'employer_id', 'staffing_request_id', 'booking_id', 'attendance_record_id',
        'invoice_id', 'pay_amount', 'pay_basis', 'approved_hours', 'amount', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => CostStatus::class,
            'pay_basis' => PayBasis::class,
            'approved_hours' => 'float',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function rateLabel(): string
    {
        return Money::rate($this->pay_amount, $this->pay_basis);
    }

    public function amountLabel(): string
    {
        return Money::amount($this->amount);
    }
}
