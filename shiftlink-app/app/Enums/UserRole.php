<?php

namespace App\Enums;

/**
 * Top-level platform roles. Employer team roles are modelled separately in
 * App\Enums\EmployerTeamRole because a team member is always an employer user
 * scoped to one company.
 */
enum UserRole: string
{
    case Worker = 'worker';
    case Employer = 'employer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Worker => 'Worker',
            self::Employer => 'Employer',
            self::Admin => 'Administrator',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Worker => 'b-teal',
            self::Employer => 'b-info',
            self::Admin => 'b-gold',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Worker => 'worker.dashboard',
            self::Employer => 'employer.dashboard',
            self::Admin => 'admin.overview',
        };
    }
}
