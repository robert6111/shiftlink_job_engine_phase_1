<?php

namespace App\Models;

use App\Enums\EmployerTeamRole;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'status', 'locale',
        'avatar_path', 'email_verified_at', 'phone_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    // ----- relationships -------------------------------------------------

    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    public function ownedEmployer(): HasOne
    {
        return $this->hasOne(Employer::class, 'owner_user_id');
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(EmployerTeamMember::class);
    }

    public function employers(): BelongsToMany
    {
        return $this->belongsToMany(Employer::class, 'employer_team_members')
            ->withPivot(['role', 'employer_branch_id', 'is_active'])
            ->withTimestamps();
    }

    public function conversationParticipations(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /** The administrator who applied the current restriction, if any. */
    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'suspended_by');
    }

    // ----- role helpers --------------------------------------------------

    public function isWorker(): bool
    {
        return $this->role === UserRole::Worker;
    }

    public function isEmployer(): bool
    {
        return $this->role === UserRole::Employer;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** The company this employer user acts for, if any. */
    public function currentEmployer(): ?Employer
    {
        if (! $this->isEmployer()) {
            return null;
        }

        $membership = $this->activeMembership();

        return $membership?->employer ?? $this->ownedEmployer;
    }

    public function activeMembership(): ?EmployerTeamMember
    {
        return $this->relationLoaded('teamMemberships')
            ? $this->teamMemberships->firstWhere('is_active', true)
            : $this->teamMemberships()->where('is_active', true)->first();
    }

    public function employerRole(): ?EmployerTeamRole
    {
        return $this->activeMembership()?->role;
    }

    /** @return array<int,string> */
    public function employerPermissions(): array
    {
        return $this->employerRole()?->permissions() ?? [];
    }

    public function hasEmployerPermission(string $permission): bool
    {
        return in_array($permission, $this->employerPermissions(), true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last) ?: 'SL';
    }

    /** Deterministic avatar tint so the same person keeps the same colour. */
    public function avatarTone(): int
    {
        return (crc32((string) $this->id) % 4) + 1;
    }

    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }
}
