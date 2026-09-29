<?php

namespace App\Services\Ratings;

use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\RaterRole;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\Booking;
use App\Models\Employer;
use App\Models\Rating;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Mutual ratings.
 *
 * A rating is only ever attached to a completed booking, one per side, and can
 * only be given by a party to that booking. Nobody can rate a stranger, rate
 * themselves, rate twice, or rate before the work is finished and approved.
 */
class RatingService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function rate(
        Booking $booking,
        User $rater,
        RaterRole $role,
        int $score,
        array $breakdown = [],
        ?string $comment = null,
        ?bool $wouldWorkAgain = null,
    ): Rating {
        if ($booking->status !== BookingStatus::Completed) {
            throw new RuntimeException('Ratings can only be given once the shift is completed and its attendance approved.');
        }

        $this->assertParty($booking, $rater, $role);

        if ($booking->ratings()->where('rater_role', $role->value)->exists()) {
            throw new RuntimeException('This booking has already been rated from your side.');
        }

        if ($score < 1 || $score > 5) {
            throw new RuntimeException('A rating must be between 1 and 5.');
        }

        return DB::transaction(function () use ($booking, $rater, $role, $score, $breakdown, $comment, $wouldWorkAgain) {
            $rating = Rating::create([
                'booking_id' => $booking->id,
                'employer_id' => $booking->employer_id,
                'worker_profile_id' => $booking->worker_profile_id,
                'rater_role' => $role->value,
                'rater_user_id' => $rater->id,
                'score' => $score,
                'punctuality' => $breakdown['punctuality'] ?? null,
                'professionalism' => $breakdown['professionalism'] ?? null,
                'communication' => $breakdown['communication'] ?? null,
                'comment' => $comment,
                'would_work_again' => $wouldWorkAgain,
            ]);

            if ($role === RaterRole::Employer) {
                $this->refreshWorkerRating($booking->worker_profile_id);
            } else {
                $this->refreshEmployerRating($booking->employer_id);
            }

            $this->audit->log(
                action: AuditAction::RatingSubmitted,
                entity: $rating,
                summary: $role->label().' on booking '.$booking->reference.' ('.$score.' of 5)',
                after: ['score' => $score, 'rater_role' => $role->value],
                actor: $rater,
            );

            return $rating;
        });
    }

    /** Worker rating is a matching factor, so scores are refreshed after it changes. */
    private function refreshWorkerRating(int $workerProfileId): void
    {
        $stats = Rating::where('worker_profile_id', $workerProfileId)
            ->where('rater_role', RaterRole::Employer->value)
            ->selectRaw('count(*) as aggregate_count, avg(score) as aggregate_avg')
            ->first();

        WorkerProfile::whereKey($workerProfileId)->update([
            'rating_count' => (int) $stats->aggregate_count,
            'rating_average' => $stats->aggregate_count ? round((float) $stats->aggregate_avg, 2) : null,
        ]);

        RecalculateWorkerMatches::dispatch($workerProfileId, 'worker_rating_changed');
    }

    /**
     * Employer rating builds worker trust. It deliberately does not feed the
     * approved worker matching weights.
     */
    private function refreshEmployerRating(int $employerId): void
    {
        $stats = Rating::where('employer_id', $employerId)
            ->where('rater_role', RaterRole::Worker->value)
            ->selectRaw('count(*) as aggregate_count, avg(score) as aggregate_avg')
            ->first();

        Employer::whereKey($employerId)->update([
            'rating_count' => (int) $stats->aggregate_count,
            'rating_average' => $stats->aggregate_count ? round((float) $stats->aggregate_avg, 2) : null,
        ]);
    }

    private function assertParty(Booking $booking, User $rater, RaterRole $role): void
    {
        if ($role === RaterRole::Worker) {
            if (! $rater->isWorker() || $rater->workerProfile?->id !== $booking->worker_profile_id) {
                throw new RuntimeException('Only the worker who did the shift can rate the employer.');
            }

            return;
        }

        if (! $rater->isEmployer() || $rater->currentEmployer()?->id !== $booking->employer_id) {
            throw new RuntimeException('Only the company that booked the worker can rate them.');
        }
    }
}
