<?php

namespace App\Enums;

/**
 * Application workflow. There is deliberately no interview step: the Master
 * Build Prompt defines these seven states only.
 */
enum ApplicationStatus: string
{
    case Applied = 'applied';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case Confirmed = 'confirmed';
    case NotSelected = 'not_selected';
    case Withdrawn = 'withdrawn';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Applied => 'Applied',
            self::UnderReview => 'Under Review',
            self::Shortlisted => 'Shortlisted',
            self::Confirmed => 'Confirmed',
            self::NotSelected => 'Not Selected',
            self::Withdrawn => 'Withdrawn',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Applied => 'b-info',
            self::UnderReview => 'b-warn',
            self::Shortlisted => 'b-teal',
            self::Confirmed => 'b-ok',
            self::NotSelected, self::Cancelled => 'b-err',
            self::Withdrawn => 'b-neutral',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Applied, self::UnderReview, self::Shortlisted], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Confirmed, self::NotSelected, self::Withdrawn, self::Cancelled], true);
    }

    /** @return array<int,self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Applied => [self::UnderReview, self::Shortlisted, self::NotSelected, self::Withdrawn, self::Cancelled],
            self::UnderReview => [self::Shortlisted, self::NotSelected, self::Withdrawn, self::Cancelled],
            self::Shortlisted => [self::Confirmed, self::UnderReview, self::NotSelected, self::Withdrawn, self::Cancelled],
            self::Confirmed => [self::Cancelled],
            self::NotSelected, self::Withdrawn, self::Cancelled => [],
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
