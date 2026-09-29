<?php

namespace App\Models;

use App\Enums\EmployerStatus;
use Database\Factories\EmployerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employer extends Model
{
    /** @use HasFactory<EmployerFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_user_id', 'name', 'trading_name', 'slug', 'registration_number',
        'tin', 'company_size', 'established_year', 'work_category_id',
        'location_id', 'area', 'address', 'website', 'about',
        'flexible_work_only_confirmed', 'logo_path', 'contact_person_name',
        'contact_person_role', 'contact_person_phone', 'contact_person_email',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => EmployerStatus::class,
            'reviewed_at' => 'datetime',
            'rating_average' => 'decimal:2',
            'flexible_work_only_confirmed' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorkCategory::class, 'work_category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(EmployerBranch::class);
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(EmployerTeamMember::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployerDocument::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(EmployerVerification::class)->latest();
    }

    public function staffingRequests(): HasMany
    {
        return $this->hasMany(StaffingRequest::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function costRecords(): HasMany
    {
        return $this->hasMany(EmployerCostRecord::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function talentPool(): HasMany
    {
        return $this->hasMany(TalentPoolEntry::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class)->where('rater_role', 'worker');
    }

    /** Only an approved company may publish requests, book or approve time. */
    public function isApproved(): bool
    {
        return $this->status === EmployerStatus::Approved;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $out = '';

        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_substr($p, 0, 1);
        }

        return mb_strtoupper($out) ?: 'CO';
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
