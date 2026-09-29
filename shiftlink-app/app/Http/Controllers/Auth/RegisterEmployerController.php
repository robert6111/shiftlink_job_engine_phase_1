<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AuditAction;
use App\Enums\EmployerStatus;
use App\Enums\EmployerTeamRole;
use App\Enums\NotificationEventKey;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterEmployerRequest;
use App\Models\Employer;
use App\Models\EmployerTeamMember;
use App\Models\Location;
use App\Models\User;
use App\Models\WorkCategory;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Company registration. The account is created immediately but the company
 * starts as "Awaiting approval": it cannot publish staffing requests or book
 * workers until an administrator approves it.
 */
class RegisterEmployerController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function create(): View
    {
        return view('auth.register-employer', [
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(RegisterEmployerRequest $request): RedirectResponse
    {
        $employer = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->string('contact_person_name')->trim()->toString(),
                'email' => $request->input('email'),
                'phone' => $request->input('phone'),
                'password' => $request->string('password')->toString(),
                'role' => UserRole::Employer->value,
                'status' => UserStatus::Active->value,
            ]);

            $employer = Employer::create([
                'owner_user_id' => $user->id,
                'name' => $request->string('company_name')->trim()->toString(),
                'trading_name' => $request->input('trading_name'),
                'slug' => $this->uniqueSlug($request->string('company_name')->toString()),
                'registration_number' => $request->input('registration_number'),
                'tin' => $request->input('tin'),
                'company_size' => $request->input('company_size'),
                'established_year' => $request->input('established_year'),
                'flexible_work_only_confirmed' => true,
                'work_category_id' => $request->input('work_category_id'),
                'location_id' => $request->input('location_id'),
                'area' => $request->input('area'),
                'address' => $request->input('address'),
                'website' => $request->input('website'),
                'about' => $request->input('about'),
                'contact_person_name' => $request->string('contact_person_name')->trim()->toString(),
                'contact_person_role' => $request->input('contact_person_role'),
                'contact_person_phone' => $request->input('phone'),
                'contact_person_email' => $request->input('email'),
                'status' => EmployerStatus::Pending->value,
            ]);

            EmployerTeamMember::create([
                'employer_id' => $employer->id,
                'user_id' => $user->id,
                'role' => EmployerTeamRole::CompanyAdmin->value,
                'is_active' => true,
                'accepted_at' => now(),
            ]);

            Auth::login($user);

            $this->audit->log(
                action: AuditAction::EmployerCorrectionRequested,
                entity: $employer,
                summary: 'Company registered and queued for approval',
                after: ['status' => EmployerStatus::Pending->value],
                actor: $user,
            );

            return $employer;
        });

        $request->session()->regenerate();

        $this->notifications->toAdmins(
            NotificationEventKey::AdminEmployerQueued,
            'Company awaiting approval',
            $employer->name.' registered and is waiting for approval.',
            route('admin.employers.show', $employer),
        );

        return redirect()
            ->route('employer.dashboard')
            ->with('status', 'Company registered. ShiftLink TZ will review your details before you can publish staffing requests.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $i = 2;

        while (Employer::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
