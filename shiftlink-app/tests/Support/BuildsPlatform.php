<?php

namespace Tests\Support;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\EmployerStatus;
use App\Enums\EmployerTeamRole;
use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Enums\StaffingRequestStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Employer;
use App\Models\EmployerBranch;
use App\Models\EmployerTeamMember;
use App\Models\Location;
use App\Models\Skill;
use App\Models\StaffingRequest;
use App\Models\StaffingRequestRequirement;
use App\Models\User;
use App\Models\WorkCategory;
use App\Models\WorkerAvailability;
use App\Models\WorkerDocument;
use App\Models\WorkerExperience;
use App\Models\WorkerProfile;
use App\Models\WorkType;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Str;

/**
 * Fixture builders shared by the test suite.
 *
 * Records are created the way the application creates them, so a test that
 * passes here reflects behaviour the running system would produce.
 */
trait BuildsPlatform
{
    protected function seedReference(): void
    {
        $this->seed(ReferenceDataSeeder::class);
    }

    protected function location(string $slug = 'dar-es-salaam'): Location
    {
        return Location::where('slug', $slug)->firstOrFail();
    }

    protected function category(string $slug = 'events'): WorkCategory
    {
        return WorkCategory::where('slug', $slug)->firstOrFail();
    }

    protected function workType(string $slug = 'shift-based'): WorkType
    {
        return WorkType::where('slug', $slug)->firstOrFail();
    }

    protected function admin(array $attributes = []): User
    {
        return User::create($attributes + [
            'name' => 'Platform Administrator',
            'email' => 'admin'.Str::random(6).'@shiftlinktz.test',
            'phone' => $this->phone(),
            'password' => 'password',
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ]);
    }

    /** An approved company with an owner, a team membership and a branch. */
    protected function employer(array $attributes = [], EmployerStatus $status = EmployerStatus::Approved): Employer
    {
        $owner = User::create([
            'name' => $attributes['contact'] ?? 'Company Owner',
            'email' => $attributes['email'] ?? ('owner'.Str::random(6).'@company.test'),
            'phone' => $this->phone(),
            'password' => 'password',
            'role' => UserRole::Employer->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ]);

        $name = $attributes['name'] ?? ('Test Company '.Str::random(4));

        $employer = Employer::create([
            'owner_user_id' => $owner->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'registration_number' => 'BRN-'.random_int(100000, 999999),
            'work_category_id' => $this->category()->id,
            'location_id' => $this->location()->id,
            'area' => 'Masaki',
            'address' => 'Plot 1, Masaki, Dar es Salaam',
            'about' => 'A company used in the automated test suite.',
            'flexible_work_only_confirmed' => true,
            'contact_person_name' => $owner->name,
            'contact_person_role' => 'Operations Manager',
            'contact_person_phone' => $owner->phone,
            'contact_person_email' => $owner->email,
            'status' => $status->value,
            'reviewed_at' => $status === EmployerStatus::Approved ? now() : null,
        ]);

        EmployerTeamMember::create([
            'employer_id' => $employer->id,
            'user_id' => $owner->id,
            'role' => EmployerTeamRole::CompanyAdmin->value,
            'is_active' => true,
            'accepted_at' => now(),
        ]);

        EmployerBranch::create([
            'employer_id' => $employer->id,
            'name' => 'Head office',
            'location_id' => $employer->location_id,
            'area' => $employer->area,
            'address' => $employer->address,
            'is_active' => true,
        ]);

        return $employer->fresh(['owner', 'branches']);
    }

    /** Add a team member with a narrower role, for permission tests. */
    protected function teamMember(Employer $employer, EmployerTeamRole $role): User
    {
        $user = User::create([
            'name' => 'Team Member '.Str::random(4),
            'email' => 'member'.Str::random(6).'@company.test',
            'phone' => $this->phone(),
            'password' => 'password',
            'role' => UserRole::Employer->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ]);

        EmployerTeamMember::create([
            'employer_id' => $employer->id,
            'user_id' => $user->id,
            'role' => $role->value,
            'is_active' => true,
            'accepted_at' => now(),
        ]);

        return $user;
    }

    /**
     * A worker who is ready for matching: located, skilled, available and with
     * a verified identity document.
     */
    protected function worker(array $attributes = []): WorkerProfile
    {
        $user = User::create([
            'name' => $attributes['name'] ?? ('Test Worker '.Str::random(4)),
            'email' => $attributes['email'] ?? ('worker'.Str::random(6).'@example.test'),
            'phone' => $attributes['phone'] ?? $this->phone(),
            'password' => $attributes['password'] ?? 'password',
            'role' => UserRole::Worker->value,
            'status' => $attributes['status'] ?? UserStatus::Active->value,
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
        ]);

        $verification = $attributes['verification'] ?? VerificationStatus::Verified;

        $profile = WorkerProfile::create([
            'user_id' => $user->id,
            'headline' => 'Flexible worker',
            'location_id' => $attributes['location_id'] ?? $this->location()->id,
            'area' => 'Kinondoni',
            'max_travel_km' => 25,
            'total_experience_months' => $attributes['months'] ?? 36,
        ]);

        $profile->forceFill([
            'verification_status' => $verification->value,
            'verification_submitted_at' => $verification === VerificationStatus::Unverified ? null : now()->subDays(10),
            'verified_at' => $verification === VerificationStatus::Verified ? now()->subDays(9) : null,
            'rating_average' => $attributes['rating'] ?? null,
            'rating_count' => $attributes['rating_count'] ?? 0,
            'profile_completed_at' => now(),
        ])->save();

        $category = $attributes['category'] ?? $this->category();

        $skills = Skill::where('work_category_id', $category->id)->limit(4)->pluck('id');
        $profile->skills()->sync($skills->mapWithKeys(fn ($id) => [$id => ['proficiency' => 'experienced']])->all());

        WorkerExperience::create([
            'worker_profile_id' => $profile->id,
            'role_title' => 'Event support',
            'organisation' => 'Previous employer',
            'work_category_id' => $category->id,
            'started_on' => now()->subYears(3),
            'ended_on' => now()->subMonths(2),
            'is_current' => false,
        ]);

        // Availability every day, wide enough to cover any test shift.
        foreach (range(0, 6) as $day) {
            WorkerAvailability::create([
                'worker_profile_id' => $profile->id,
                'kind' => WorkerAvailability::KIND_RECURRING,
                'day_of_week' => $day,
                'start_time' => '00:00:00',
                'end_time' => '23:59:00',
                'is_available' => true,
            ]);
        }

        $document = WorkerDocument::create([
            'worker_profile_id' => $profile->id,
            'type' => DocumentType::NationalId->value,
            'reference_number' => '19900101-'.random_int(10000, 99999).'-00001-11',
            'file_path' => 'worker-documents/'.$profile->id.'/'.Str::uuid()->toString().'.pdf',
            'original_name' => 'national-id.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 12345,
        ]);

        $document->forceFill([
            'status' => $verification === VerificationStatus::Verified
                ? DocumentStatus::Verified->value
                : DocumentStatus::Pending->value,
            'reviewed_at' => $verification === VerificationStatus::Verified ? now()->subDays(9) : null,
        ])->save();

        return $profile->fresh(['user', 'skills', 'availabilities', 'documents', 'experiences', 'location']);
    }

    /** A published staffing request that is publicly visible and matchable. */
    protected function staffingRequest(Employer $employer, array $overrides = []): StaffingRequest
    {
        $category = $overrides['category'] ?? $this->category();
        $workType = $overrides['workType'] ?? $this->workType();
        $date = $overrides['work_date'] ?? now()->addDays(5)->toDateString();

        $request = StaffingRequest::create([
            'reference' => 'SR-TEST-'.Str::upper(Str::random(6)),
            'employer_id' => $employer->id,
            'employer_branch_id' => $employer->branches->first()?->id,
            'created_by' => $employer->owner_user_id,
            'title' => $overrides['title'] ?? 'Event Support Assistant',
            'work_category_id' => $category->id,
            'work_type_id' => $workType->id,
            'description' => $overrides['description']
                ?? 'Support a corporate evening function: guest registration, directing guests to seating, assisting the catering team and helping clear the venue afterwards.',
            'location_id' => $overrides['location_id'] ?? $this->location()->id,
            'area' => 'Masaki',
            'work_date' => $date,
            'start_time' => $overrides['start_time'] ?? '16:00',
            'end_time' => $overrides['end_time'] ?? '22:00',
            'ends_next_day' => false,
            'headcount' => $overrides['headcount'] ?? 2,
            'min_experience_months' => $overrides['min_experience_months'] ?? 12,
            'pay_amount' => $overrides['pay_amount'] ?? 45000,
            'pay_basis' => ($overrides['pay_basis'] ?? PayBasis::PerShift)->value,
            'instructions' => 'Report to the site supervisor fifteen minutes before the shift begins.',
            'status' => StaffingRequestStatus::Requested->value,
            'moderation_status' => ($overrides['moderation_status'] ?? ModerationStatus::Approved)->value,
        ]);

        $request->forceFill([
            'submitted_at' => now()->subDays(2),
            'moderated_at' => ($overrides['moderation_status'] ?? ModerationStatus::Approved) === ModerationStatus::Pending ? null : now()->subDay(),
            'published_at' => ($overrides['moderation_status'] ?? ModerationStatus::Approved) === ModerationStatus::Approved ? now()->subDay() : null,
        ])->save();

        $skills = Skill::where('work_category_id', $category->id)->limit(4)->pluck('id')->values();

        // Integer keys must survive, so the arrays are unioned rather than merged.
        $payload = $skills->take(2)->mapWithKeys(fn ($id) => [$id => ['is_required' => true]])->all()
            + $skills->slice(2)->mapWithKeys(fn ($id) => [$id => ['is_required' => false]])->all();

        $request->skills()->sync($payload);

        StaffingRequestRequirement::create([
            'staffing_request_id' => $request->id,
            'kind' => StaffingRequestRequirement::KIND_DOCUMENT,
            'document_type' => DocumentType::NationalId->value,
            'description' => 'National ID (NIDA) verified on the worker profile',
            'is_mandatory' => true,
        ]);

        return $request->fresh(['skills', 'requirements', 'employer', 'location', 'category', 'workType']);
    }

    private function phone(): string
    {
        return '+2557'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    }
}
