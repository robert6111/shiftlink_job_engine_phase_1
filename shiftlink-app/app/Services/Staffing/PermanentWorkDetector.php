<?php

namespace App\Services\Staffing;

/**
 * Permanent employment is out of scope for ShiftLink TZ.
 *
 * A staffing request cannot select a permanent work type - none exists - so
 * this detector catches the other route in: wording that describes permanent
 * employment. Matches are surfaced to the employer as a validation error and to
 * the administrator in the moderation queue.
 */
class PermanentWorkDetector
{
    /** @var array<int,string> */
    private const PHRASES = [
        'permanent position',
        'permanent role',
        'permanent job',
        'permanent vacancy',
        'permanent employment',
        'permanent contract',
        'permanent staff',
        'permanent basis',
        'full-time permanent',
        'full time permanent',
        'permanent and pensionable',
        'pensionable',
        'indefinite contract',
        'open-ended contract',
        'open ended contract',
        'career opportunity',
        'career progression to a permanent',
        'long-term employment',
        'long term employment',
        'become a permanent',
        'leading to permanent',
        'view to permanent',
        'monthly salary',
        'annual salary',
        'salaried position',
        'per month',
        'per annum',
        'p.a.',
        'gross monthly',
        'net monthly salary',
        'employment contract of unlimited',
    ];

    /**
     * Phrases that look permanent but are not, so a legitimate request is not
     * blocked, e.g. an internship that mentions a monthly stipend period.
     *
     * @var array<int,string>
     */
    private const ALLOWED_CONTEXT = [
        'not a permanent',
        'no permanent',
        'never permanent',
        'this is not permanent',
    ];

    /**
     * @return array<int,string> the matched phrases, empty when the text is clean
     */
    public function scan(string ...$fields): array
    {
        $text = strtolower(trim(implode(' ', array_filter($fields))));

        if ($text === '') {
            return [];
        }

        foreach (self::ALLOWED_CONTEXT as $allowed) {
            if (str_contains($text, $allowed)) {
                return [];
            }
        }

        $hits = [];

        foreach (self::PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $hits[] = $phrase;
            }
        }

        // The word on its own, e.g. a title of "Permanent Warehouse Supervisor".
        // Permanent work is out of scope, so any standalone use is surfaced for
        // a person to look at rather than quietly allowed through.
        if ($hits === [] && preg_match('/\bpermanent(ly)?\b/', $text, $match) === 1) {
            $hits[] = $match[0];
        }

        return array_values(array_unique($hits));
    }

    public function looksPermanent(string ...$fields): bool
    {
        return $this->scan(...$fields) !== [];
    }

    public function message(array $hits): string
    {
        return 'This request uses wording associated with permanent employment ("'
            .implode('", "', array_slice($hits, 0, 3))
            .'"). ShiftLink TZ supports flexible work only — temporary, part-time, casual, '
            .'shift-based, seasonal and internship or attachment work. Reword the request, '
            .'and state the rate per hour, per shift or per day.';
    }
}
