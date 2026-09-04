<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerExperience extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_profile_id', 'role_title', 'organisation', 'work_category_id',
        'started_on', 'ended_on', 'is_current', 'summary',
    ];

    protected function casts(): array
    {
        return ['started_on' => 'date', 'ended_on' => 'date', 'is_current' => 'boolean'];
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorkCategory::class, 'work_category_id');
    }

    public function months(): int
    {
        $end = $this->is_current || ! $this->ended_on ? now() : $this->ended_on;

        return max(0, $this->started_on->diffInMonths($end));
    }
}
