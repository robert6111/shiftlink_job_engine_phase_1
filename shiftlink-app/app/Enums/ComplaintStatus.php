<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case AwaitingResponse = 'awaiting_response';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::UnderReview => 'Under review',
            self::AwaitingResponse => 'Awaiting response',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open => 'b-err',
            self::UnderReview => 'b-warn',
            self::AwaitingResponse => 'b-info',
            self::Resolved => 'b-ok',
            self::Closed => 'b-neutral',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Open, self::UnderReview, self::AwaitingResponse], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
