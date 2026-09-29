<?php

namespace App\Http\Controllers\Worker;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Application;
use App\Services\Staffing\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ApplicationController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly ApplicationService $applications) {}

    public function index(Request $request): View
    {
        $profile = $this->profile();

        $tab = in_array($request->input('tab'), ['open', 'confirmed', 'closed'], true)
            ? $request->input('tab') : 'open';

        $statuses = match ($tab) {
            'confirmed' => [ApplicationStatus::Confirmed->value],
            'closed' => [
                ApplicationStatus::NotSelected->value,
                ApplicationStatus::Withdrawn->value,
                ApplicationStatus::Cancelled->value,
            ],
            default => [
                ApplicationStatus::Applied->value,
                ApplicationStatus::UnderReview->value,
                ApplicationStatus::Shortlisted->value,
            ],
        };

        $applications = $profile->applications()
            ->whereIn('status', $statuses)
            ->with(['staffingRequest.employer', 'staffingRequest.location', 'staffingRequest.workType', 'booking'])
            ->latest('applied_at')
            ->paginate(config('shiftlink.pagination.default'))
            ->withQueryString();

        $counts = $profile->applications()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('worker.applications', [
            'profile' => $profile,
            'applications' => $applications,
            'tab' => $tab,
            'counts' => $counts,
        ]);
    }

    public function withdraw(Application $application): RedirectResponse
    {
        $this->authorize('withdraw', $application);

        try {
            $this->applications->withdraw($application, request()->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('worker.applications')
            ->with('status', 'Application withdrawn.');
    }
}
