<?php

namespace App\Enums;

enum EmployerStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case CorrectionRequested = 'correction_requested';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::CorrectionRequested => 'Correction requested',
            self::Suspended => 'Suspended',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Approved => 'b-ok',
            self::Rejected => 'b-err',
            self::CorrectionRequested => 'b-info',
            self::Suspended => 'b-err',
        };
    }

    /** Only an approved company may publish staffing requests and book workers. */
    public function canOperate(): bool
    {
        return $this === self::Approved;
    }
}
