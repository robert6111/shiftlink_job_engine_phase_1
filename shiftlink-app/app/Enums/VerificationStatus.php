<?php

namespace App\Enums;

/**
 * Overall worker identity-verification state, derived from the documents the
 * worker submitted and the decision an administrator recorded.
 */
enum VerificationStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Not submitted',
            self::Pending => 'Verification pending',
            self::Verified => 'Verified',
            self::Rejected => 'Verification rejected',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Unverified => 'Unverified',
            self::Pending => 'Pending',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Unverified => 'b-neutral',
            self::Pending => 'b-warn',
            self::Verified => 'b-ok',
            self::Rejected => 'b-err',
        };
    }
}
