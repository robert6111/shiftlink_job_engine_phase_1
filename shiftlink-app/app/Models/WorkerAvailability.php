<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerAvailability extends Model
{
    use HasFactory;

    public const KIND_RECURRING = 'recurring';

    public const KIND_DATE = 'date';

    protected $fillable = [
        'worker_profile_id', 'kind', 'day_of_week', 'available_on',
        'start_time', 'end_time', 'is_available',
    ];

    protected function casts(): array
    {
        return ['available_on' => 'date', 'is_available' => 'boolean'];
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function isRecurring(): bool
    {
        return $this->kind === self::KIND_RECURRING;
    }

    public function dayName(): string
    {
        return [
            0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday',
            4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday',
        ][$this->day_of_week] ?? '';
    }

    public function label(): string
    {
        return $this->isRecurring()
            ? $this->dayName()
            : $this->available_on->format('D j M Y');
    }

    public function timeRange(): string
    {
        return substr((string) $this->start_time, 0, 5).' - '.substr((string) $this->end_time, 0, 5);
    }
}
