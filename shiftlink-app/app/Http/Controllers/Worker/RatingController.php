<?php

namespace App\Http\Controllers\Worker;

use App\Enums\BookingStatus;
use App\Enums\RaterRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Booking;
use App\Services\Ratings\RatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RatingController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly RatingService $ratings) {}

    public function index(): View
    {
        $profile = $this->profile();

        // Ratings the employer gave this worker.
        $received = $profile->ratingsReceived()
            ->with(['employer', 'booking.staffingRequest'])
            ->latest()
            ->paginate(config('shiftlink.pagination.default'));

        // Completed bookings this worker has not yet rated.
        $awaiting = $profile->bookings()
            ->where('status', BookingStatus::Completed->value)
            ->whereDoesntHave('ratings', fn ($q) => $q->where('rater_role', RaterRole::Worker->value))
            ->with(['employer', 'staffingRequest'])
            ->orderByDesc('scheduled_start')
            ->get();

        return view('worker.ratings', [
            'profile' => $profile,
            'received' => $received,
            'awaiting' => $awaiting,
            'given' => $profile->ratingsGiven()->with('employer')->latest()->get(),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('rateAsWorker', $booking);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'between:1,5'],
            'communication' => ['nullable', 'integer', 'between:1,5'],
            'professionalism' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'would_work_again' => ['nullable', 'boolean'],
        ]);

        try {
            $this->ratings->rate(
                booking: $booking,
                rater: $request->user(),
                role: RaterRole::Worker,
                score: (int) $validated['score'],
                breakdown: [
                    'communication' => $validated['communication'] ?? null,
                    'professionalism' => $validated['professionalism'] ?? null,
                ],
                comment: $validated['comment'] ?? null,
                wouldWorkAgain: $request->has('would_work_again') ? $request->boolean('would_work_again') : null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('worker.ratings.index')
            ->with('status', 'Thank you. Your rating for '.$booking->employer->name.' has been recorded.');
    }
}
