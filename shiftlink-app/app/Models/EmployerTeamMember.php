<?php

namespace App\Models;

use App\Enums\EmployerTeamRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerTeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'employer_id', 'user_id', 'role', 'employer_branch_id', 'is_active',
        'invited_by', 'invited_at', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'role' => EmployerTeamRole::class,
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(EmployerBranch::class, 'employer_branch_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** @return array<int,string> */
    public function permissions(): array
    {
        return $this->role->permissions();
    }
}
