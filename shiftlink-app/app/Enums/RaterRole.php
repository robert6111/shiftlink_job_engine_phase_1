<?php

namespace App\Enums;

/**
 * Which side of a completed booking submitted a rating. Exactly one rating per
 * side per booking is permitted.
 */
enum RaterRole: string
{
    case Worker = 'worker';
    case Employer = 'employer';

    public function label(): string
    {
        return match ($this) {
            self::Worker => 'Worker rated the employer',
            self::Employer => 'Employer rated the worker',
        };
    }

    public function opposite(): self
    {
        return $this === self::Worker ? self::Employer : self::Worker;
    }
}
