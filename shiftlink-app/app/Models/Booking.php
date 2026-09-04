<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PayBasis;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'staffing_request_id', 'employer_id', 'worker_profile_id',
        'application_id', 'status', 'pay_amount', 'pay_basis', 'scheduled_start',
        'scheduled_end', 'instructions', 'confirmed_by', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'pay_basis' => PayBasis::class,
            'scheduled_start' => 'datetime',
            'scheduled_end' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class);
    }

    public function earning(): HasOne
    {
        return $this->hasOne(EarningRecord::class);
    }

    public function costRecord(): HasOne
    {
        return $this->hasOne(EmployerCostRecord::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function payLabel(): string
    {
        return Money::rate($this->pay_amount, $this->pay_basis);
    }

    public function scheduledHours(): float
    {
        return round($this->scheduled_start->diffInMinutes($this->scheduled_end) / 60, 2);
    }

    /**
     * Indicative cost before attendance is approved. Explicitly indicative:
     * the real cost is produced only when the employer approves the hours.
     */
    public function indicativeCost(): int
    {
        return Money::shiftValue($this->pay_amount, $this->pay_basis, $this->scheduledHours());
    }

    public function isCompleted(): bool
    {
        return $this->status === BookingStatus::Completed;
    }

    public function ratingBy(string $raterRole): ?Rating
    {
        return $this->ratings->firstWhere('rater_role', $raterRole);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
