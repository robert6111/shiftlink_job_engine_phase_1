<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_profile_id', 'minimum_hourly_rate', 'accepts_night_shifts',
        'accepts_weekends', 'notice_hours',
    ];

    protected function casts(): array
    {
        return ['accepts_night_shifts' => 'boolean', 'accepts_weekends' => 'boolean'];
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }
}
