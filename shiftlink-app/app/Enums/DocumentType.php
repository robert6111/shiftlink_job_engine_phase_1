<?php

namespace App\Enums;

enum DocumentType: string
{
    case NationalId = 'national_id';
    case Passport = 'passport';
    case VotersId = 'voters_id';
    case DrivingLicence = 'driving_licence';
    case Cv = 'cv';
    case Certificate = 'certificate';

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'National ID (NIDA)',
            self::Passport => 'Passport',
            self::VotersId => 'Voter ID',
            self::DrivingLicence => 'Driving licence',
            self::Cv => 'CV / Resume',
            self::Certificate => 'Certificate',
        };
    }

    /** Identity documents satisfy the identity requirement for verification. */
    public function isIdentity(): bool
    {
        return in_array($this, [self::NationalId, self::Passport, self::VotersId, self::DrivingLicence], true);
    }

    /** Documents that carry a sensitive reference number never shown to employers. */
    public function hasSensitiveNumber(): bool
    {
        return $this->isIdentity();
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
