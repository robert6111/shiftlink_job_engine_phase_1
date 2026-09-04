<?php

namespace App\Models;

use App\Enums\RaterRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    protected $fillable = [
        'booking_id', 'employer_id', 'worker_profile_id', 'rater_role',
        'rater_user_id', 'score', 'punctuality', 'professionalism',
        'communication', 'comment', 'would_work_again',
    ];

    protected function casts(): array
    {
        return ['rater_role' => RaterRole::class, 'would_work_again' => 'boolean'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rater_user_id');
    }
}
