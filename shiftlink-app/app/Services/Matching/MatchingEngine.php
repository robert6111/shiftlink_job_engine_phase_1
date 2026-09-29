<?php

namespace App\Services\Matching;

use App\Enums\BookingStatus;
use App\Enums\DocumentStatus;
use App\Enums\VerificationStatus;
use App\Models\StaffingRequest;
use App\Models\WorkerAvailability;
use App\Models\WorkerProfile;
use Carbon\CarbonImmutable;

/**
 * The single authoritative Phase 1 matching calculation.
 *
 * Deterministic, explainable and testable. No machine learning. The approved
 * weights come from config/shiftlink.php and total 100:
 *
 *   Skills 30 | Experience 18 | Availability 18 | Location 14 | Documents 10 | Rating 10
 *
 * No other class in the application calculates a match score.
 */
class MatchingEngine
{
    /** @return array<string,int> */
    public function weights(): array
    {
        return config('shiftlink.matching.weights');
    }

    public function totalWeight(): int
    {
        return array_sum($this->weights());
    }

    public function score(WorkerProfile $worker, StaffingRequest $request): MatchResult
    {
        $w = $this->weights();
        $reasons = [];
        $notes = [];

        $factors = [
            'skills' => $this->skills($worker, $request, $w['skills'], $reasons, $notes),
            'experience' => $this->experience($worker, $request, $w['experience'], $reasons, $notes),
            'availability' => $this->availability($worker, $request, $w['availability'], $reasons, $notes),
            'location' => $this->location($worker, $request, $w['location'], $reasons, $notes),
            'documents' => $this->documents($worker, $request, $w['documents'], $reasons, $notes),
            'rating' => $this->rating($worker, $w['rating'], $reasons, $notes),
        ];

        $total = min((float) $this->totalWeight(), round(array_sum($factors), 2));

        return new MatchResult($total, $factors, $reasons, $notes);
    }

    // -----------------------------------------------------------------
    // Skills - 30
    // -----------------------------------------------------------------
    private function skills(WorkerProfile $worker, StaffingRequest $request, int $weight, array &$reasons, array &$notes): float
    {
        $workerSkillIds = $worker->skills->pluck('id')->all();
        $required = $request->skills->filter(fn ($s) => (bool) $s->pivot->is_required);
        $optional = $request->skills->reject(fn ($s) => (bool) $s->pivot->is_required);

        if ($required->isEmpty() && $optional->isEmpty()) {
            // No named skills on the request: fall back to category relevance.
            $inCategory = $worker->skills->contains(
                fn ($s) => $s->work_category_id === $request->work_category_id
            );
            $ratio = $inCategory ? 1.0 : 0.6;
            $notes['skills'] = $inCategory
                ? 'No specific skills requested; worker has skills in this category'
                : 'No specific skills requested';

            if ($inCategory) {
                $reasons[] = 'Skills relevant to '.$request->category->name;
            }

            return $weight * $ratio;
        }

        $matchedRequired = $required->whereIn('id', $workerSkillIds);
        $matchedOptional = $optional->whereIn('id', $workerSkillIds);

        $requiredRatio = $required->isEmpty() ? null : $matchedRequired->count() / $required->count();
        $optionalRatio = $optional->isEmpty() ? null : $matchedOptional->count() / $optional->count();

        $ratio = match (true) {
            $requiredRatio !== null && $optionalRatio !== null => (0.8 * $requiredRatio) + (0.2 * $optionalRatio),
            $requiredRatio !== null => $requiredRatio,
            default => $optionalRatio,
        };

        $matchedNames = $matchedRequired->merge($matchedOptional)->pluck('name');

        if ($matchedNames->isNotEmpty()) {
            $reasons[] = $matchedNames->count() === 1
                ? 'Required skill matched: '.$matchedNames->first()
                : 'Required skills matched: '.$matchedNames->take(3)->implode(', ');
        }

        $notes['skills'] = $matchedRequired->count().' of '.$required->count().' required skills matched'
            .($optional->isNotEmpty() ? ', '.$matchedOptional->count().' of '.$optional->count().' preferred' : '');

        return $weight * $ratio;
    }

    // -----------------------------------------------------------------
    // Experience - 18
    // -----------------------------------------------------------------
    private function experience(WorkerProfile $worker, StaffingRequest $request, int $weight, array &$reasons, array &$notes): float
    {
        $months = (int) $worker->total_experience_months;
        $requiredMonths = (int) $request->min_experience_months;

        $target = $requiredMonths > 0
            ? $requiredMonths
            : (int) round(((float) config('shiftlink.matching.experience_target_years', 3)) * 12);

        $depth = $target > 0 ? min(1.0, $months / $target) : 1.0;

        $experiences = $worker->experiences;
        $relevance = match (true) {
            $experiences->isEmpty() => 0.0,
            $experiences->contains(fn ($e) => $e->work_category_id === $request->work_category_id) => 1.0,
            default => 0.5,
        };

        $ratio = (0.7 * $depth) + (0.3 * $relevance);

        if ($relevance === 1.0) {
            $reasons[] = 'Relevant work experience in '.$request->category->name;
        }

        $years = round($months / 12, 1);
        $notes['experience'] = $requiredMonths > 0
            ? $years.' years recorded against a '.round($requiredMonths / 12, 1).' year requirement'
            : $years.' years of recorded experience';

        if ($requiredMonths > 0 && $months >= $requiredMonths) {
            $reasons[] = 'Meets the requested experience level';
        }

        return $weight * $ratio;
    }

    // -----------------------------------------------------------------
    // Availability - 18
    // -----------------------------------------------------------------
    private function availability(WorkerProfile $worker, StaffingRequest $request, int $weight, array &$reasons, array &$notes): float
    {
        $start = $request->startsAt();
        $end = $request->endsAt();

        // A confirmed booking that overlaps the shift makes the worker unavailable.
        if ($this->hasConflictingBooking($worker, $start, $end)) {
            $notes['availability'] = 'Already booked for another shift at this time';

            return 0.0;
        }

        $shiftMinutes = max(1, $start->diffInMinutes($end));
        $covered = 0;

        foreach ($worker->availabilities as $block) {
            if (! $block->is_available) {
                continue;
            }

            $covered += $this->coverageMinutes($block, $start, $end);
        }

        $ratio = min(1.0, $covered / $shiftMinutes);

        if ($ratio >= 1.0) {
            $reasons[] = 'Available at the requested time';
        } elseif ($ratio > 0) {
            $reasons[] = 'Partly available at the requested time';
        }

        $notes['availability'] = $ratio >= 1.0
            ? 'Availability covers '.$start->format('D j M').' '.$start->format('H:i').'-'.$end->format('H:i')
            : round($ratio * 100).'% of the shift falls inside the declared availability';

        return $weight * $ratio;
    }

    private function hasConflictingBooking(WorkerProfile $worker, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return $worker->bookings()
            ->whereIn('status', [
                BookingStatus::Confirmed->value,
                BookingStatus::InProgress->value,
                BookingStatus::AwaitingApproval->value,
            ])
            ->where('scheduled_start', '<', $end)
            ->where('scheduled_end', '>', $start)
            ->exists();
    }

    /** Minutes of the shift window covered by one availability block. */
    private function coverageMinutes(WorkerAvailability $block, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $total = 0;
        // An overnight block belongs to the day it starts on, so the day
        // before the shift is examined too: a 22:00-06:00 Friday block is
        // what covers a shift beginning 00:30 on the Saturday.
        $day = $start->startOfDay()->subDay();
        $lastDay = $end->startOfDay();

        while ($day->lessThanOrEqualTo($lastDay)) {
            $applies = $block->isRecurring()
                ? (int) $block->day_of_week === (int) $day->dayOfWeek
                : $block->available_on?->isSameDay($day) === true;

            if ($applies) {
                $blockStart = CarbonImmutable::parse($day->format('Y-m-d').' '.substr((string) $block->start_time, 0, 8));
                $blockEnd = CarbonImmutable::parse($day->format('Y-m-d').' '.substr((string) $block->end_time, 0, 8));

                if ($blockEnd->lessThanOrEqualTo($blockStart)) {
                    $blockEnd = $blockEnd->addDay();
                }

                $overlapStart = $blockStart->greaterThan($start) ? $blockStart : $start;
                $overlapEnd = $blockEnd->lessThan($end) ? $blockEnd : $end;

                if ($overlapEnd->greaterThan($overlapStart)) {
                    $total += $overlapStart->diffInMinutes($overlapEnd);
                }
            }

            $day = $day->addDay();
        }

        return $total;
    }

    // -----------------------------------------------------------------
    // Location - 14
    // -----------------------------------------------------------------
    private function location(WorkerProfile $worker, StaffingRequest $request, int $weight, array &$reasons, array &$notes): float
    {
        if ($worker->location_id && $worker->location_id === $request->location_id) {
            $reasons[] = 'Worker is based in '.$request->location->name;
            $notes['location'] = 'Same location as the shift';

            return (float) $weight;
        }

        $distance = $this->distanceKm($worker, $request);

        if ($distance !== null) {
            $radius = max(1, (int) $worker->max_travel_km);
            $falloff = max(1, (int) config('shiftlink.matching.location_falloff_km', 25));

            if ($distance <= $radius) {
                $reasons[] = 'Within the distance the worker travels';
                $notes['location'] = round($distance, 1).' km away, inside a '.$radius.' km travel radius';

                return (float) $weight;
            }

            $ratio = max(0.0, 1 - (($distance - $radius) / $falloff));
            $notes['location'] = round($distance, 1).' km away, outside the '.$radius.' km travel radius';

            return $weight * $ratio;
        }

        if ($worker->location && $request->location && $worker->location->region === $request->location->region) {
            $notes['location'] = 'Same region ('.$request->location->region.') but a different town';

            return $weight * 0.6;
        }

        $notes['location'] = 'Different location to the shift';

        return 0.0;
    }

    private function distanceKm(WorkerProfile $worker, StaffingRequest $request): ?float
    {
        $wLat = $worker->latitude ?? $worker->location?->latitude;
        $wLng = $worker->longitude ?? $worker->location?->longitude;
        $rLat = $request->latitude ?? $request->location?->latitude;
        $rLng = $request->longitude ?? $request->location?->longitude;

        if ($wLat === null || $wLng === null || $rLat === null || $rLng === null) {
            return null;
        }

        $earth = 6371;
        $dLat = deg2rad((float) $rLat - (float) $wLat);
        $dLng = deg2rad((float) $rLng - (float) $wLng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad((float) $wLat)) * cos(deg2rad((float) $rLat)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    // -----------------------------------------------------------------
    // Documents - 10
    // -----------------------------------------------------------------
    private function documents(WorkerProfile $worker, StaffingRequest $request, int $weight, array &$reasons, array &$notes): float
    {
        $identityFactor = match ($worker->verification_status) {
            VerificationStatus::Verified => 1.0,
            VerificationStatus::Pending => 0.4,
            default => 0.0,
        };

        $requiredTypes = $request->requirements
            ->where('kind', 'document')
            ->where('is_mandatory', true)
            ->pluck('document_type')
            ->filter()
            ->unique();

        if ($requiredTypes->isEmpty()) {
            if ($identityFactor === 1.0) {
                $reasons[] = 'Identity documents verified';
            }
            $notes['documents'] = $worker->verification_status->label();

            return $weight * $identityFactor;
        }

        $verifiedTypes = $worker->documents
            ->where('status', DocumentStatus::Verified)
            ->map(fn ($d) => $d->type->value)
            ->unique();

        $matched = $requiredTypes->intersect($verifiedTypes)->count();
        $docRatio = $matched / $requiredTypes->count();

        if ($docRatio >= 1.0) {
            $reasons[] = 'All required documents verified';
        }

        $notes['documents'] = $matched.' of '.$requiredTypes->count().' required documents verified; '
            .strtolower($worker->verification_status->shortLabel()).' identity';

        return $weight * ((0.5 * $identityFactor) + (0.5 * $docRatio));
    }

    // -----------------------------------------------------------------
    // Rating - 10
    // -----------------------------------------------------------------
    private function rating(WorkerProfile $worker, int $weight, array &$reasons, array &$notes): float
    {
        if ((int) $worker->rating_count === 0) {
            // A worker with no completed shifts is neither rewarded nor
            // punished: a fixed neutral baseline keeps the score explainable.
            $notes['rating'] = 'No ratings yet - neutral baseline applied';

            return $weight * 0.6;
        }

        $average = (float) $worker->rating_average;
        $ratio = max(0.0, min(1.0, $average / 5));

        if ($average >= 4.5) {
            $reasons[] = 'Strong worker rating ('.number_format($average, 1).' of 5)';
        }

        $notes['rating'] = number_format($average, 1).' of 5 from '.$worker->rating_count
            .' rating'.($worker->rating_count === 1 ? '' : 's');

        return $weight * $ratio;
    }
}
