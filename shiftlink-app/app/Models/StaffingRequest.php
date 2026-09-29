<?php

namespace App\Models;

use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Enums\StaffingRequestStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\StaffingRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffingRequest extends Model
{
    /** @use HasFactory<StaffingRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'reference', 'employer_id', 'employer_branch_id', 'created_by', 'title',
        'work_category_id', 'work_type_id', 'description', 'location_id', 'area',
        'latitude', 'longitude', 'work_date', 'start_time', 'end_time',
        'ends_next_day', 'headcount', 'min_experience_months', 'pay_amount',
        'pay_basis', 'instructions', 'status', 'moderation_status',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'ends_next_day' => 'boolean',
            'pay_basis' => PayBasis::class,
            'status' => StaffingRequestStatus::class,
            'moderation_status' => ModerationStatus::class,
            'moderated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    // ----- relationships -------------------------------------------------

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(EmployerBranch::class, 'employer_branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorkCategory::class, 'work_category_id');
    }

    public function workType(): BelongsTo
    {
        return $this->belongsTo(WorkType::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'staffing_request_skills')
            ->withPivot('is_required');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(StaffingRequestRequirement::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function shortlists(): HasMany
    {
        return $this->hasMany(Shortlist::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function matchingScores(): HasMany
    {
        return $this->hasMany(MatchingScore::class);
    }

    public function costRecords(): HasMany
    {
        return $this->hasMany(EmployerCostRecord::class);
    }

    // ----- scopes --------------------------------------------------------

    /** Approved by moderation and in a live state - the only publicly visible set. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        // Columns are table-qualified because this scope is also applied to
        // queries that join work_types, work_categories and locations.
        return $query->where('staffing_requests.moderation_status', ModerationStatus::Approved->value)
            ->whereIn('staffing_requests.status', [
                StaffingRequestStatus::Requested->value,
                StaffingRequestStatus::Matching->value,
                StaffingRequestStatus::PartiallyFilled->value,
            ])
            ->whereNotNull('staffing_requests.published_at')
            ->whereDate('staffing_requests.work_date', '>=', now()->toDateString());
    }

    /** The set the matching engine considers. */
    public function scopeMatchable(Builder $query): Builder
    {
        return $query->publiclyVisible();
    }

    // ----- derived values ------------------------------------------------

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $this->work_date->format('Y-m-d').' '.substr((string) $this->start_time, 0, 8)
        );
    }

    public function endsAt(): CarbonImmutable
    {
        $end = CarbonImmutable::parse(
            $this->work_date->format('Y-m-d').' '.substr((string) $this->end_time, 0, 8)
        );

        return $this->ends_next_day ? $end->addDay() : $end;
    }

    public function scheduledHours(): float
    {
        return round($this->startsAt()->diffInMinutes($this->endsAt()) / 60, 2);
    }

    public function payLabel(): string
    {
        return Money::rate($this->pay_amount, $this->pay_basis);
    }

    public function timeRange(): string
    {
        return substr((string) $this->start_time, 0, 5).' - '.substr((string) $this->end_time, 0, 5);
    }

    public function positionsRemaining(): int
    {
        return max(0, $this->headcount - $this->positions_filled);
    }

    public function isFull(): bool
    {
        return $this->positionsRemaining() === 0;
    }

    public function isPublished(): bool
    {
        return $this->moderation_status === ModerationStatus::Approved
            && $this->published_at !== null;
    }

    public function acceptsApplications(): bool
    {
        return $this->isPublished()
            && $this->status->acceptsApplications()
            && ! $this->isFull()
            && $this->startsAt()->isFuture();
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
