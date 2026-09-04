<?php

namespace App\Http\Controllers\Employer;

use App\Enums\AuditAction;
use App\Enums\EmployerTeamRole;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\EmployerTeamMember;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Employer team and permissions.
 *
 * Roles map to explicit permission sets that policies enforce on every request.
 * Removing a permission genuinely blocks the action, it does not merely hide a
 * menu link.
 */
class TeamController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $employer = $this->employer();
        $this->authorize('manageTeam', $employer);

        return view('employer.team.index', [
            'employer' => $employer,
            'members' => $employer->teamMembers()
                ->with(['user', 'branch', 'inviter'])
                ->get()
                ->sortBy(fn (EmployerTeamMember $m) => $m->role->value),
            'roles' => EmployerTeamRole::cases(),
            'permissionGroups' => Permission::groups(),
            'branches' => $employer->branches()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageTeam', $employer);

        $request->merge([
            'phone' => Phone::normalise($request->input('phone')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(EmployerTeamRole::class)],
            'employer_branch_id' => [
                'nullable',
                'required_if:role,'.EmployerTeamRole::BranchManager->value,
                Rule::exists('employer_branches', 'id')->where('employer_id', $employer->id),
            ],
        ], [
            'employer_branch_id.required_if' => 'Choose the branch this branch manager is responsible for.',
        ]);

        $existing = User::where('email', $validated['email'])->first();

        if ($existing && ! $existing->isEmployer()) {
            return back()->withInput()->with('error',
                'That email address already belongs to a '.strtolower($existing->role->label()).' account.');
        }

        if ($existing && EmployerTeamMember::where('user_id', $existing->id)->where('is_active', true)->exists()) {
            return back()->withInput()->with('error', 'That person already belongs to a company on ShiftLink TZ.');
        }

        $temporaryPassword = null;

        DB::transaction(function () use ($employer, $validated, $request, $existing, &$temporaryPassword) {
            $user = $existing;

            if (! $user) {
                $temporaryPassword = Str::password(14);

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?: null,
                    'password' => $temporaryPassword,
                    'role' => UserRole::Employer->value,
                    'status' => UserStatus::Active->value,
                ]);
            }

            $member = EmployerTeamMember::updateOrCreate(
                ['employer_id' => $employer->id, 'user_id' => $user->id],
                [
                    'role' => $validated['role'],
                    'employer_branch_id' => $validated['employer_branch_id'] ?? null,
                    'is_active' => true,
                    'invited_by' => $request->user()->id,
                    'invited_at' => now(),
                ]
            );

            $this->audit->log(
                action: AuditAction::TeamMemberAdded,
                entity: $member,
                summary: 'Added '.$user->name.' as '.EmployerTeamRole::from($validated['role'])->label(),
                after: ['user_id' => $user->id, 'role' => $validated['role']],
            );
        });

        return back()->with('status', $validated['name'].' added to the team.'
            .($temporaryPassword ? ' Temporary password (shown once): '.$temporaryPassword : ''));
    }

    public function update(Request $request, EmployerTeamMember $member): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageTeam', $employer);
        abort_unless($member->employer_id === $employer->id, 403);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(EmployerTeamRole::class)],
            'employer_branch_id' => [
                'nullable',
                'required_if:role,'.EmployerTeamRole::BranchManager->value,
                Rule::exists('employer_branches', 'id')->where('employer_id', $employer->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // A company must always keep at least one active administrator.
        if ($this->wouldRemoveLastAdmin($employer, $member, $validated)) {
            return back()->with('error', 'The company must keep at least one active Company Admin.');
        }

        $before = ['role' => $member->role->value, 'is_active' => $member->is_active];

        $member->update([
            'role' => $validated['role'],
            'employer_branch_id' => $validated['employer_branch_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->log(
            action: AuditAction::TeamMemberUpdated,
            entity: $member,
            summary: 'Updated team member '.$member->user->name,
            before: $before,
            after: ['role' => $member->role->value, 'is_active' => $member->is_active],
        );

        return back()->with('status', $member->user->name.' updated.');
    }

    public function destroy(EmployerTeamMember $member): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageTeam', $employer);
        abort_unless($member->employer_id === $employer->id, 403);

        if ($member->user_id === $employer->owner_user_id) {
            return back()->with('error', 'The company owner cannot be removed from the team.');
        }

        if ($this->wouldRemoveLastAdmin($employer, $member, ['role' => null, 'is_active' => false])) {
            return back()->with('error', 'The company must keep at least one active Company Admin.');
        }

        $name = $member->user->name;

        $this->audit->log(
            action: AuditAction::TeamMemberRemoved,
            entity: $member,
            summary: 'Removed '.$name.' from the team',
            before: ['role' => $member->role->value],
        );

        $member->delete();

        return back()->with('status', $name.' removed from the team.');
    }

    /** @param array<string,mixed> $validated */
    private function wouldRemoveLastAdmin($employer, EmployerTeamMember $member, array $validated): bool
    {
        if ($member->role !== EmployerTeamRole::CompanyAdmin) {
            return false;
        }

        $staysAdmin = ($validated['role'] ?? null) === EmployerTeamRole::CompanyAdmin->value
            && (bool) ($validated['is_active'] ?? true);

        if ($staysAdmin) {
            return false;
        }

        return $employer->teamMembers()
            ->where('role', EmployerTeamRole::CompanyAdmin->value)
            ->where('is_active', true)
            ->where('id', '!=', $member->id)
            ->doesntExist();
    }
}
