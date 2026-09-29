<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MatchingScoreHistory;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Scheduled housekeeping. Two technical tables are pruned on a window from
 * config/shiftlink.php; the platform's record of what happened to real work
 * and pay is not, and that is asserted here so it stays a deliberate choice.
 */
class RetentionTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_matching_history_past_the_window_is_pruned_and_recent_rows_are_kept(): void
    {
        $days = (int) config('shiftlink.retention.matching_history_days');
        $request = $this->staffingRequest($this->employer());
        $worker = $this->worker();

        $old = $this->history($request->id, $worker->id, now()->subDays($days + 1));
        $recent = $this->history($request->id, $worker->id, now()->subDays($days - 1));

        $this->artisan('model:prune', ['--model' => [MatchingScoreHistory::class]])->assertSuccessful();

        $this->assertNull($old->fresh(), 'A calculation past the window should be pruned.');
        $this->assertNotNull($recent->fresh(), 'A calculation inside the window must be kept.');
    }

    public function test_a_spent_verification_code_is_pruned_past_its_window(): void
    {
        $days = (int) config('shiftlink.retention.verification_code_days');

        $old = $this->code(now()->subDays($days + 1));
        $recent = $this->code(now()->subDays($days - 1));

        $this->artisan('model:prune', ['--model' => [VerificationCode::class]])->assertSuccessful();

        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
    }

    public function test_the_audit_trail_is_never_pruned(): void
    {
        $entry = AuditLog::create([
            'action' => 'attendance.approved',
            'summary' => 'Approved 8h on booking BK-2026-000001',
        ]);

        $entry->forceFill(['created_at' => now()->subYears(3)])->save();

        // Every prunable model in the application, not just the two above.
        $this->artisan('model:prune')->assertSuccessful();

        $this->assertNotNull(
            $entry->fresh(),
            'Audit history is the record of what happened to real work and pay. '
            .'Removing it is a business decision, never housekeeping.',
        );
    }

    private function history(int $requestId, int $workerId, $calculatedAt): MatchingScoreHistory
    {
        return MatchingScoreHistory::create([
            'staffing_request_id' => $requestId,
            'worker_profile_id' => $workerId,
            'total_score' => 71.5,
            'skills_score' => 24, 'experience_score' => 12, 'availability_score' => 14,
            'location_score' => 14, 'documents_score' => 4, 'rating_score' => 3.5,
            'explanation' => ['reasons' => []],
            'trigger' => 'worker_skills_changed',
            'calculated_at' => $calculatedAt,
        ]);
    }

    private function code($createdAt): VerificationCode
    {
        $code = VerificationCode::create([
            'destination' => '+255712345678',
            'channel' => 'log',
            'purpose' => VerificationCode::PURPOSE_REGISTRATION,
            'code_hash' => Hash::make('123456'),
            'expires_at' => $createdAt->copy()->addMinutes(10),
            'consumed_at' => $createdAt,
        ]);

        $code->forceFill(['created_at' => $createdAt])->save();

        return $code;
    }
}
