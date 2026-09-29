<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only record of every matching calculation. */
class MatchingScoreHistory extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $fillable = [
        'matching_run_id', 'staffing_request_id', 'worker_profile_id',
        'total_score', 'skills_score', 'experience_score', 'availability_score',
        'location_score', 'documents_score', 'rating_score', 'explanation',
        'trigger', 'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'explanation' => 'array',
            'calculated_at' => 'datetime',
            'total_score' => 'float',
            'skills_score' => 'float',
            'experience_score' => 'float',
            'availability_score' => 'float',
            'location_score' => 'float',
            'documents_score' => 'float',
            'rating_score' => 'float',
        ];
    }

    /**
     * One recalculation appends a row per worker, so this table outgrows
     * every other. Rows past the retention window are removed; the current
     * score for each pair lives in matching_scores and is never pruned.
     */
    public function prunable(): Builder
    {
        return static::where(
            'calculated_at',
            '<',
            now()->subDays((int) config('shiftlink.retention.matching_history_days', 90)),
        );
    }

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(MatchingRun::class, 'matching_run_id');
    }

    public function factors(): array
    {
        $weights = config('shiftlink.matching.weights');

        return [
            ['label' => 'Skills', 'score' => $this->skills_score, 'max' => $weights['skills']],
            ['label' => 'Experience', 'score' => $this->experience_score, 'max' => $weights['experience']],
            ['label' => 'Availability', 'score' => $this->availability_score, 'max' => $weights['availability']],
            ['label' => 'Location', 'score' => $this->location_score, 'max' => $weights['location']],
            ['label' => 'Documents', 'score' => $this->documents_score, 'max' => $weights['documents']],
            ['label' => 'Rating', 'score' => $this->rating_score, 'max' => $weights['rating']],
        ];
    }
}
