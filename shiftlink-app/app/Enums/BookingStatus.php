<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case AwaitingApproval = 'awaiting_approval';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::InProgress => 'In progress',
            self::AwaitingApproval => 'Awaiting approval',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No show',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Confirmed => 'b-teal',
            self::InProgress => 'b-info',
            self::AwaitingApproval => 'b-warn',
            self::Completed => 'b-ok',
            self::Cancelled, self::NoShow => 'b-err',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::InProgress, self::AwaitingApproval], true);
    }

    /** @return array<int,self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Confirmed => [self::InProgress, self::Cancelled, self::NoShow],
            self::InProgress => [self::AwaitingApproval, self::Cancelled, self::NoShow],
            self::AwaitingApproval => [self::Completed, self::InProgress],
            self::Completed, self::Cancelled, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
