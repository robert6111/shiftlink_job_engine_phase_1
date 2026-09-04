<?php

namespace App\Http\Controllers\Employer;

use App\Enums\BookingStatus;
use App\Enums\RaterRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Booking;
use App\Models\Rating;
use App\Services\Ratings\RatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RatingController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly RatingService $ratings) {}

    public function index(): View
    {
        $employer = $this->employer();

        return view('employer.ratings.index', [
            'employer' => $employer,
            'awaiting' => $employer->bookings()
                ->where('status', BookingStatus::Completed->value)
                ->whereDoesntHave('ratings', fn ($q) => $q->where('rater_role', RaterRole::Employer->value))
                ->with(['workerProfile.user', 'staffingRequest'])
                ->orderByDesc('scheduled_start')
                ->paginate(config('shiftlink.pagination.tables')),
            'given' => Rating::where('employer_id', $employer->id)
                ->where('rater_role', RaterRole::Employer->value)
                ->with(['workerProfile.user', 'booking.staffingRequest'])
                ->latest()
                ->limit(20)
                ->get(),
            'received' => Rating::where('employer_id', $employer->id)
                ->where('rater_role', RaterRole::Worker->value)
                ->with(['workerProfile.user', 'booking.staffingRequest'])
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }

    public function create(Booking $booking): View
    {
        $this->authorize('rateAsEmployer', $booking);

        $booking->load(['workerProfile.user', 'workerProfile.location', 'staffingRequest.location', 'attendance']);

        return view('employer.ratings.create', [
            'employer' => $this->employer(),
            'booking' => $booking,
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('rateAsEmployer', $booking);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'between:1,5'],
            'punctuality' => ['nullable', 'integer', 'between:1,5'],
            'professionalism' => ['nullable', 'integer', 'between:1,5'],
            'communication' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'would_work_again' => ['nullable', 'boolean'],
            'add_to_talent_pool' => ['nullable', 'boolean'],
        ]);

        try {
            $this->ratings->rate(
                booking: $booking,
                rater: $request->user(),
                role: RaterRole::Employer,
                score: (int) $validated['score'],
                breakdown: [
                    'punctuality' => $validated['punctuality'] ?? null,
                    'professionalism' => $validated['professionalism'] ?? null,
                    'communication' => $validated['communication'] ?? null,
                ],
                comment: $validated['comment'] ?? null,
                wouldWorkAgain: $request->has('would_work_again') ? $request->boolean('would_work_again') : null,
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->boolean('add_to_talent_pool')) {
            return redirect()
                ->route('employer.talent.index')
                ->with('status', 'Rating saved. Add '.$booking->workerProfile->user->name.' to your talent pool below.');
        }

        return redirect()
            ->route('employer.ratings.index')
            ->with('status', 'Rating saved for '.$booking->workerProfile->user->name.'.');
    }
}
