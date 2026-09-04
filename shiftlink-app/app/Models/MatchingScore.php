<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchingScore extends Model
{
    protected $fillable = [
        'staffing_request_id', 'worker_profile_id', 'total_score', 'skills_score',
        'experience_score', 'availability_score', 'location_score',
        'documents_score', 'rating_score', 'explanation', 'calculated_at',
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

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function percentage(): int
    {
        return (int) round($this->total_score);
    }

    /** Factor rows for the "Why this match?" breakdown. */
    public function factors(): array
    {
        $weights = config('shiftlink.matching.weights');

        return [
            ['key' => 'skills', 'label' => 'Skills', 'score' => $this->skills_score, 'max' => $weights['skills']],
            ['key' => 'experience', 'label' => 'Experience', 'score' => $this->experience_score, 'max' => $weights['experience']],
            ['key' => 'availability', 'label' => 'Availability', 'score' => $this->availability_score, 'max' => $weights['availability']],
            ['key' => 'location', 'label' => 'Location', 'score' => $this->location_score, 'max' => $weights['location']],
            ['key' => 'documents', 'label' => 'Documents', 'score' => $this->documents_score, 'max' => $weights['documents']],
            ['key' => 'rating', 'label' => 'Rating', 'score' => $this->rating_score, 'max' => $weights['rating']],
        ];
    }

    /** @return array<int,string> */
    public function reasons(): array
    {
        return $this->explanation['reasons'] ?? [];
    }

    public function factorNote(string $key): ?string
    {
        return $this->explanation['notes'][$key] ?? null;
    }
}
