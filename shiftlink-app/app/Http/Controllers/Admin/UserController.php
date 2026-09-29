<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * User management.
 *
 * Suspending or blocking an account is a restrictive action, so it always
 * requires a reason, is confirmed in the interface and is written to the audit
 * log. Accounts are never deleted: their bookings, attendance and earnings are
 * transactional history.
 */
class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $query = User::query()
            ->with(['workerProfile.location', 'teamMemberships.employer'])
            ->when($request->input('role'), fn ($q, $role) => $q->where('role', $role))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
            ))
            ->latest('created_at');

        return view('admin.users.index', [
            'users' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'filters' => $request->only(['role', 'status', 'q']),
            'roles' => collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all(),
            'statuses' => collect(UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'counts' => [
                'total' => User::count(),
                'workers' => User::where('role', UserRole::Worker->value)->count(),
                'employers' => User::where('role', UserRole::Employer->value)->count(),
                'admins' => User::where('role', UserRole::Admin->value)->count(),
                'suspended' => User::whereIn('status', [UserStatus::Suspended->value, UserStatus::Blocked->value])->count(),
            ],
        ]);
    }

    public function show(User $user): View
    {
        $user->load(['workerProfile.location', 'teamMemberships.employer', 'ownedEmployer']);

        return view('admin.users.show', [
            'user' => $user,
            'activity' => AuditLog::where('user_id', $user->id)
                ->orWhere(fn ($q) => $q->where('entity_type', User::class)->where('entity_id', $user->id))
                ->latest('created_at')->limit(30)->get(),
            'stats' => $this->stats($user),
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change the status of your own account.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
            'reason' => ['nullable', 'required_unless:status,active', 'string', 'max:500'],
        ], [
            'reason.required_unless' => 'Record why this account is being restricted.',
        ]);

        $status = UserStatus::from($validated['status']);
        $from = $user->status;

        // The platform must always keep one active administrator.
        if ($user->isAdmin() && $status !== UserStatus::Active
            && User::where('role', UserRole::Admin->value)
                ->where('status', UserStatus::Active->value)
                ->where('id', '!=', $user->id)->doesntExist()) {
            return back()->with('error', 'At least one active administrator must remain.');
        }

        $user->forceFill([
            'status' => $status->value,
            'suspended_at' => $status === UserStatus::Active ? null : now(),
            'suspension_reason' => $status === UserStatus::Active ? null : $validated['reason'],
            'suspended_by' => $status === UserStatus::Active ? null : $request->user()->id,
        ])->save();

        $this->audit->log(
            action: match ($status) {
                UserStatus::Active => AuditAction::UserReinstated,
                UserStatus::Blocked => AuditAction::UserBlocked,
                default => AuditAction::UserSuspended,
            },
            entity: $user,
            summary: $user->name.' marked '.strtolower($status->label())
                .($validated['reason'] ?? '' ? ': '.$validated['reason'] : ''),
            before: ['status' => $from->value],
            after: ['status' => $status->value, 'reason' => $validated['reason'] ?? null],
        );

        return back()->with('status', $user->name.' is now '.strtolower($status->label()).'.');
    }

    /** @return array<string,mixed> */
    private function stats(User $user): array
    {
        if ($user->isWorker() && $user->workerProfile) {
            $profile = $user->workerProfile;

            return [
                'Applications' => $profile->applications()->count(),
                'Bookings' => $profile->bookings()->count(),
                'Shifts completed' => $profile->shifts_completed,
                'Verification' => $profile->verification_status->label(),
                'Rating' => $profile->rating_count
                    ? number_format((float) $profile->rating_average, 1).' of 5 ('.$profile->rating_count.')'
                    : 'No ratings yet',
            ];
        }

        if ($user->isEmployer() && ($employer = $user->currentEmployer())) {
            return [
                'Company' => $employer->name,
                'Company status' => $employer->status->label(),
                'Team role' => $user->employerRole()?->label() ?? '-',
                'Staffing requests' => $employer->staffingRequests()->count(),
                'Bookings' => $employer->bookings()->count(),
            ];
        }

        return [
            'Role' => $user->role->label(),
            'Last sign-in' => $user->last_login_at?->format('j M Y H:i') ?? 'Never',
            'Audit entries' => AuditLog::where('user_id', $user->id)->count(),
        ];
    }
}
