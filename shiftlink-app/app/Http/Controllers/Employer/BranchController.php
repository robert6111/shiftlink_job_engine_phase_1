<?php

namespace App\Http\Controllers\Employer;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\EmployerBranch;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    use ResolvesEmployer;

    public function index(): View
    {
        $employer = $this->employer();

        $branches = $employer->branches()
            ->with(['location', 'manager'])
            ->withCount([
                'staffingRequests',
                'staffingRequests as active_requests_count' => fn ($q) => $q->whereIn('status', [
                    \App\Enums\StaffingRequestStatus::Requested->value,
                    \App\Enums\StaffingRequestStatus::Matching->value,
                    \App\Enums\StaffingRequestStatus::PartiallyFilled->value,
                    \App\Enums\StaffingRequestStatus::FullyBooked->value,
                ]),
            ])
            ->orderBy('name')
            ->get();

        // Bookings per branch, from the requests those branches raised.
        $bookingCounts = $employer->bookings()
            ->join('staffing_requests', 'staffing_requests.id', '=', 'bookings.staffing_request_id')
            ->whereNot('bookings.status', BookingStatus::Cancelled->value)
            ->selectRaw('staffing_requests.employer_branch_id as branch_id, count(*) as aggregate')
            ->groupBy('staffing_requests.employer_branch_id')
            ->pluck('aggregate', 'branch_id');

        return view('employer.branches.index', [
            'employer' => $employer,
            'branches' => $branches,
            'bookingCounts' => $bookingCounts,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'managers' => $employer->teamMembers()->where('is_active', true)->with('user')->get(),
            'canManage' => request()->user()->can('manageBranches', $employer),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageBranches', $employer);

        $validated = $this->validated($request, $employer->id);

        EmployerBranch::create($validated + ['employer_id' => $employer->id]);

        return back()->with('status', 'Branch added.');
    }

    public function update(Request $request, EmployerBranch $branch): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageBranches', $employer);
        abort_unless($branch->employer_id === $employer->id, 403);

        $branch->update($this->validated($request, $employer->id, $branch->id));

        return back()->with('status', 'Branch updated.');
    }

    public function destroy(EmployerBranch $branch): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageBranches', $employer);
        abort_unless($branch->employer_id === $employer->id, 403);

        // Branches with history are deactivated, never deleted, so the
        // staffing requests that reference them stay intact.
        if ($branch->staffingRequests()->exists()) {
            $branch->update(['is_active' => false]);

            return back()->with('status', 'Branch deactivated. Its past staffing requests are kept.');
        }

        $branch->delete();

        return back()->with('status', 'Branch removed.');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, int $employerId, ?int $branchId = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:160',
                Rule::unique('employer_branches', 'name')->where('employer_id', $employerId)->ignore($branchId),
            ],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'area' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'manager_user_id' => [
                'nullable',
                Rule::exists('employer_team_members', 'user_id')->where('employer_id', $employerId),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Your company already has a branch with that name.',
        ]);
    }
}
