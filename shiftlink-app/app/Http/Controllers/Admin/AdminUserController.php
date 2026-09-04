<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administrator accounts. Only an administrator reaches this screen; a worker
 * or employer receives 403 from the role middleware before the controller runs.
 */
class AdminUserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $admins = User::where('role', UserRole::Admin->value)
            ->orderBy('name')
            ->get();

        return view('admin.admin-users.index', [
            'admins' => $admins,
            'statuses' => collect(UserStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'activity' => AuditLog::whereIn('user_id', $admins->pluck('id'))
                ->with('user')
                ->latest('created_at')
                ->limit(15)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => Phone::normalise($request->input('phone')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')],
        ]);

        // The password is generated, shown once and never stored in plain text.
        $password = Str::password(16);

        $admin = User::create($validated + [
            'password' => $password,
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ]);

        $this->audit->log(
            action: AuditAction::AdminUserCreated,
            entity: $admin,
            summary: 'Created administrator account for '.$admin->name,
            after: ['email' => $admin->email, 'role' => UserRole::Admin->value],
        );

        return back()->with('status',
            'Administrator created. Temporary password, shown once: '.$password);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ]);

        $status = UserStatus::from($validated['status']);

        if ($user->id === $request->user()->id && $status !== UserStatus::Active) {
            return back()->with('error', 'You cannot deactivate your own administrator account.');
        }

        if ($status !== UserStatus::Active
            && User::where('role', UserRole::Admin->value)
                ->where('status', UserStatus::Active->value)
                ->where('id', '!=', $user->id)->doesntExist()) {
            return back()->with('error', 'At least one active administrator must remain.');
        }

        $before = ['name' => $user->name, 'status' => $user->status->value];

        $user->update([
            'name' => $validated['name'],
            'status' => $status->value,
        ]);

        $this->audit->log(
            action: AuditAction::AdminUserUpdated,
            entity: $user,
            summary: 'Administrator '.$user->name.' updated',
            before: $before,
            after: ['name' => $user->name, 'status' => $status->value],
        );

        return back()->with('status', 'Administrator updated.');
    }
}
