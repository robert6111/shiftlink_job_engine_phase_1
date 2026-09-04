<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A repeat-staffing relationship. Not a permanent recruitment database: it
 * exists so an employer can re-book a worker for future temporary shifts.
 */
class TalentPoolEntry extends Model
{
    protected $fillable = [
        'employer_id', 'worker_profile_id', 'added_by', 'notes',
        'engagements_count', 'last_worked_on', 'average_rating',
    ];

    protected function casts(): array
    {
        return ['last_worked_on' => 'date', 'average_rating' => 'decimal:2'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
