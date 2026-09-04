<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatchingRun extends Model
{
    protected $fillable = [
        'staffing_request_id', 'worker_profile_id', 'triggered_by', 'trigger',
        'pairs_evaluated', 'duration_ms',
    ];

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MatchingScoreHistory::class);
    }
}
