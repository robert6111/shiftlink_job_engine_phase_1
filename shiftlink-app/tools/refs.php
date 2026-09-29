<?php

/**
 * Emits real record identifiers from the development database so the smoke
 * check follows genuine URLs instead of guessed ids.
 *
 * References are scoped to the demo account that will request them: an
 * employer must be given one of their OWN staffing requests, because asking
 * for another company's record correctly returns 403.
 */
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Employer;
use App\Models\MatchingScoreHistory;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Contracts\Console\Kernel;

// Imports stay above this line: they are compile-time aliases, so a use
// statement placed after the bootstrap call would not apply to it.
require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$refs = [];

// ---- public: any publicly visible request -----------------------------
$refs['request'] = StaffingRequest::publiclyVisible()->value('reference');
$refs['pendingRequest'] = StaffingRequest::where('moderation_status', 'pending')
    ->whereNotNull('submitted_at')->value('reference');

// ---- worker: the demo worker's own booking and an open shift ----------
$worker = User::where('phone', '+255713000201')->first()?->workerProfile;

if ($worker) {
    $refs['workerBooking'] = $worker->bookings()->latest('scheduled_start')->value('reference');
    $refs['workerShift'] = StaffingRequest::publiclyVisible()->value('reference');

    // A published shift this worker has not applied to yet.
    $refs['unappliedShift'] = StaffingRequest::publiclyVisible()
        ->whereDoesntHave('applications', fn ($q) => $q->where('worker_profile_id', $worker->id))
        ->value('reference');

    // A shift the worker has finished and had approved.
    $refs['workerCompletedBooking'] = $worker->bookings()
        ->where('status', 'completed')->value('reference');

    // The shift the worker is on right now, for the live check-in screen.
    $refs['workerActiveBooking'] = $worker->bookings()
        ->whereHas('attendance', fn ($q) => $q->where('status', 'checked_in'))
        ->value('reference');
}

// ---- employer: a request and booking owned by the demo employer -------
$employerUser = User::where('email', 'amina.juma@zanfast.co.tz')->first();
$employer = $employerUser?->currentEmployer();

if ($employer) {
    $ownRequest = $employer->staffingRequests()
        ->withCount('applications')
        ->orderByDesc('applications_count')
        ->first();

    $refs['employerRequest'] = $ownRequest?->reference;

    // A request this company can still edit and still book against.
    $editable = $employer->staffingRequests()
        ->whereIn('status', ['requested', 'matching', 'partially_filled'])
        ->withCount('applications')
        ->orderByDesc('applications_count')
        ->first();

    $refs['employerEditableRequest'] = $editable?->reference;
    $refs['employerBooking'] = $employer->bookings()->value('reference');

    // A completed booking this company can still rate, for the rating screen.
    $refs['rateableBooking'] = $employer->bookings()
        ->where('status', 'completed')
        ->whereDoesntHave('ratings', fn ($q) => $q->where('rater_role', 'employer'))
        ->value('reference');

    // A worker with a genuine relationship to this company.
    $refs['employerWorker'] = $ownRequest
        ? $ownRequest->applications()->value('worker_profile_id')
        : null;
}

// ---- admin: anything, since administrators see the whole platform -----
$refs['workerProfile'] = WorkerProfile::value('id');
$refs['employer'] = Employer::value('id');
$refs['history'] = MatchingScoreHistory::value('id');
$refs['complaint'] = Complaint::value('reference');

// A case the demo worker is actually a party to.
if ($worker) {
    $refs['workerComplaint'] = Complaint::where('complainant_id', $worker->user_id)
        ->orWhere('respondent_id', $worker->user_id)
        ->value('reference');
}
$refs['user'] = User::where('role', 'worker')->value('id');

echo json_encode(array_filter($refs, fn ($v) => $v !== null), JSON_PRETTY_PRINT);
