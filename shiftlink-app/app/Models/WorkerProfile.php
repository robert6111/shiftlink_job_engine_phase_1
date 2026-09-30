<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\VerificationStatus;
use Database\Factories\WorkerProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WorkerProfile extends Model
{
    /** @use HasFactory<WorkerProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'headline', 'bio', 'date_of_birth', 'gender', 'location_id',
        'area', 'latitude', 'longitude', 'max_travel_km', 'total_experience_months',
        'payout_wallet', 'payout_msisdn', 'payout_account_name',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'verification_status' => VerificationStatus::class,
            'verification_submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'rating_average' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    // ----- relationships -------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'worker_skill')
            ->withPivot(['years_experience', 'proficiency'])
            ->withTimestamps();
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(WorkerExperience::class)->orderByDesc('started_on');
    }

    public function preference(): HasOne
    {
        return $this->hasOne(WorkerPreference::class);
    }

    public function preferredCategories(): BelongsToMany
    {
        return $this->belongsToMany(WorkCategory::class, 'worker_preferred_categories');
    }

    public function preferredWorkTypes(): BelongsToMany
    {
        return $this->belongsToMany(WorkType::class, 'worker_preferred_work_types');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(WorkerAvailability::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(WorkerDocument::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(EarningRecord::class);
    }

    public function matchingScores(): HasMany
    {
        return $this->hasMany(MatchingScore::class);
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class)->where('rater_role', 'employer');
    }

    public function ratingsGiven(): HasMany
    {
        return $this->hasMany(Rating::class)->where('rater_role', 'worker');
    }

    public function talentPoolEntries(): HasMany
    {
        return $this->hasMany(TalentPoolEntry::class);
    }

    // ----- state ---------------------------------------------------------

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    public function verifiedDocuments(): HasMany
    {
        return $this->documents()->where('status', DocumentStatus::Verified->value);
    }

    public function hasVerifiedIdentity(): bool
    {
        return $this->documents
            ->where('status', DocumentStatus::Verified)
            ->contains(fn (WorkerDocument $d) => $d->type->isIdentity());
    }

    /**
     * Personalised matching only begins once the worker profile carries enough
     * information for a meaningful score. Anonymous visitors never qualify.
     */
    public function isMatchReady(): bool
    {
        return $this->missingProfileRequirements() === [];
    }

    /** @return array<int,string> */
    public function missingProfileRequirements(): array
    {
        $missing = [];

        if (! $this->location_id) {
            $missing[] = 'Add the area you live in';
        }

        if ($this->skills()->count() < (int) config('shiftlink.profile.min_skills', 1)) {
            $missing[] = 'Add at least one skill';
        }

        if ($this->availabilities()->where('is_available', true)->count() < (int) config('shiftlink.profile.min_availability_blocks', 1)) {
            $missing[] = 'Set your availability';
        }

        if ($this->documents()->count() === 0) {
            $missing[] = 'Upload an identity document';
        }

        return $missing;
    }

    public function experienceYears(): float
    {
        return round($this->total_experience_months / 12, 1);
    }

    public function scopeMatchReady(Builder $query): Builder
    {
        return $query->whereNotNull('location_id')
            ->whereHas('skills')
            ->whereHas('availabilities', fn (Builder $q) => $q->where('is_available', true));
    }
}
