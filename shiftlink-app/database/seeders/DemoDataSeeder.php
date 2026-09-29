<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\EmployerStatus;
use App\Enums\EmployerTeamRole;
use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Enums\RaterRole;
use App\Enums\StaffingRequestStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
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
use App\Models\WorkerPreference;
use App\Models\WorkerProfile;
use App\Models\WorkType;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use App\Services\Matching\MatchingService;
use App\Services\Ratings\RatingService;
use App\Services\Staffing\ApplicationService;
use App\Services\Staffing\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Development and demonstration records.
 *
 * Everything here is created through the real services, so the demo database
 * contains genuine bookings, attendance, earnings, costs, matching scores,
 * ratings and audit entries rather than hand-written rows.
 *
 * This seeder never runs in production - see DatabaseSeeder.
 */
class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        $this->command?->info('Seeding ShiftLink TZ demonstration data...');

        $locations = Location::pluck('id', 'slug');
        $categories = WorkCategory::pluck('id', 'slug');
        $workTypes = WorkType::pluck('id', 'slug');

        $employers = $this->employers($locations, $categories);
        $workers = $this->workers($locations, $categories);
        $requests = $this->staffingRequests($employers, $locations, $categories, $workTypes);

        // Real matching, run through the authoritative service.
        $matching = app(MatchingService::class);
        foreach ($requests as $request) {
            $matching->recalculateForRequest($request, 'demo_seed');
        }

        $this->lifecycle($requests, $workers, $employers);
        $this->complaints($workers);
        $this->rejectedVerification($workers);

        $this->command?->info('Demo data ready. Every demo account uses the password: '.self::PASSWORD);
    }

    /** @return array<string,Employer> */
    private function employers($locations, $categories): array
    {
        $definitions = [
            [
                'ZanFast Logistics Ltd', 'zanfast', 'Amina Juma', 'amina.juma@zanfast.co.tz', '+255712000101',
                'warehousing-logistics', 'dar-es-salaam', 'Ubungo', EmployerStatus::Approved,
                'Third-party logistics provider operating distribution centres in Dar es Salaam and Mwanza, regularly staffing short-term warehouse and dispatch shifts.',
            ],
            [
                'Coastal Events TZ', 'coastal', 'Neema Mushi', 'neema.mushi@coastalevents.co.tz', '+255712000102',
                'events', 'dar-es-salaam', 'Masaki', EmployerStatus::Approved,
                'Event management company running corporate functions, conferences and weddings across the coast.',
            ],
            [
                'Bahari Hotel Group', 'bahari', 'Said Kombo', 'said.kombo@baharihotels.co.tz', '+255712000103',
                'hospitality', 'zanzibar-city', 'Stone Town', EmployerStatus::Approved,
                'Hotel group covering banqueting, housekeeping and restaurant service peaks with flexible staff.',
            ],
            [
                'Mwanza Retail Partners', 'mwanza-retail', 'Grace Peter', 'grace.peter@mwanzaretail.co.tz', '+255712000104',
                'retail', 'mwanza', 'Nyamagana', EmployerStatus::Pending,
                'Supermarket operator staffing tills and shelf replenishment through peak trading periods.',
            ],
        ];

        $employers = [];

        foreach ($definitions as [$name, $key, $contact, $email, $phone, $category, $location, $area, $status, $about]) {
            $user = User::create([
                'name' => $contact,
                'email' => $email,
                'phone' => $phone,
                'password' => self::PASSWORD,
                'role' => UserRole::Employer->value,
                'status' => UserStatus::Active->value,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);

            $employer = Employer::create([
                'owner_user_id' => $user->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'registration_number' => 'BRN-'.random_int(100000, 999999),
                'tin' => (string) random_int(100000000, 999999999),
                'company_size' => '51 – 200 employees',
                'established_year' => random_int(2005, 2020),
                'work_category_id' => $categories[$category],
                'location_id' => $locations[$location],
                'area' => $area,
                'address' => 'Plot '.random_int(10, 90).', '.$area.', '.ucfirst(str_replace('-', ' ', $location)),
                'about' => $about,
                'flexible_work_only_confirmed' => true,
                'contact_person_name' => $contact,
                'contact_person_role' => 'Operations Manager',
                'contact_person_phone' => $phone,
                'contact_person_email' => $email,
                'status' => $status->value,
                'reviewed_at' => $status === EmployerStatus::Approved ? now()->subDays(20) : null,
            ]);

            EmployerTeamMember::create([
                'employer_id' => $employer->id,
                'user_id' => $user->id,
                'role' => EmployerTeamRole::CompanyAdmin->value,
                'is_active' => true,
                'accepted_at' => now()->subDays(20),
            ]);

            EmployerBranch::create([
                'employer_id' => $employer->id,
                'name' => 'Head office',
                'location_id' => $locations[$location],
                'area' => $area,
                'address' => $employer->address,
                'contact_name' => $contact,
                'contact_phone' => $phone,
                'manager_user_id' => $user->id,
                'is_active' => true,
            ]);

            $employers[$key] = $employer;
        }

        // A second team member with a narrower role, to demonstrate permissions.
        $finance = User::create([
            'name' => 'Peter Massawe',
            'email' => 'peter.massawe@zanfast.co.tz',
            'phone' => '+255712000105',
            'password' => self::PASSWORD,
            'role' => UserRole::Employer->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ]);

        EmployerTeamMember::create([
            'employer_id' => $employers['zanfast']->id,
            'user_id' => $finance->id,
            'role' => EmployerTeamRole::Finance->value,
            'is_active' => true,
            'accepted_at' => now()->subDays(10),
        ]);

        return $employers;
    }

    /** @return array<int,WorkerProfile> */
    private function workers($locations, $categories): array
    {
        $definitions = [
            ['Juma Mwangosi', '+255713000201', 'juma.mwangosi@example.co.tz', 'dar-es-salaam', 'Kinondoni', ['events', 'hospitality'], VerificationStatus::Verified, 36, 4.8, 14],
            ['Neema Mkumbo', '+255713000202', 'neema.mkumbo@example.co.tz', 'dar-es-salaam', 'Mikocheni', ['hospitality'], VerificationStatus::Verified, 60, 4.6, 22],
            ['Baraka Lyimo', '+255713000203', null, 'dar-es-salaam', 'Ubungo', ['warehousing-logistics'], VerificationStatus::Verified, 24, 4.4, 9],
            ['Asha Salum', '+255713000204', 'asha.salum@example.co.tz', 'zanzibar-city', 'Stone Town', ['hospitality', 'cleaning'], VerificationStatus::Verified, 48, 4.9, 18],
            ['Frank Kessy', '+255713000205', null, 'mwanza', 'Nyamagana', ['retail', 'warehousing-logistics'], VerificationStatus::Pending, 12, null, 0],
            ['Sara Ndosi', '+255713000206', 'sara.ndosi@example.co.tz', 'dar-es-salaam', 'Masaki', ['events', 'office-support'], VerificationStatus::Verified, 18, 4.2, 5],
            ['Emmanuel Shirima', '+255713000207', null, 'arusha', 'Sakina', ['events', 'seasonal'], VerificationStatus::Unverified, 6, null, 0],
            ['Rehema Mally', '+255713000208', 'rehema.mally@example.co.tz', 'dar-es-salaam', 'Kijitonyama', ['cleaning'], VerificationStatus::Verified, 30, 4.7, 11],
        ];

        $profiles = [];

        foreach ($definitions as [$name, $phone, $email, $location, $area, $cats, $verification, $months, $rating, $ratingCount]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => self::PASSWORD,
                'role' => UserRole::Worker->value,
                'status' => UserStatus::Active->value,
                'phone_verified_at' => now(),
                'email_verified_at' => $email ? now() : null,
            ]);

            $profile = WorkerProfile::create([
                'user_id' => $user->id,
                'headline' => 'Flexible worker — '.collect($cats)->map(fn ($c) => ucwords(str_replace('-', ' ', $c)))->implode(', '),
                'location_id' => $locations[$location],
                'area' => $area,
                'max_travel_km' => random_int(10, 30),
                'total_experience_months' => $months,
                'verification_status' => $verification->value,
                'verification_submitted_at' => $verification === VerificationStatus::Unverified ? null : now()->subDays(30),
                'verified_at' => $verification === VerificationStatus::Verified ? now()->subDays(28) : null,
                'rating_average' => $rating,
                'rating_count' => $ratingCount,
                'profile_completed_at' => now()->subDays(30),
            ]);

            WorkerPreference::create([
                'worker_profile_id' => $profile->id,
                'accepts_night_shifts' => (bool) random_int(0, 1),
                'accepts_weekends' => true,
                'notice_hours' => 12,
            ]);

            $skillIds = Skill::whereIn('work_category_id', collect($cats)->map(fn ($c) => $categories[$c]))
                ->inRandomOrder()->limit(random_int(3, 6))->pluck('id');

            $profile->skills()->sync($skillIds->mapWithKeys(fn ($id) => [$id => [
                'years_experience' => (int) round($months / 12),
                'proficiency' => 'intermediate',
            ]])->all());

            $profile->preferredCategories()->sync(collect($cats)->map(fn ($c) => $categories[$c])->all());

            foreach ($cats as $i => $cat) {
                WorkerExperience::create([
                    'worker_profile_id' => $profile->id,
                    'role_title' => ucwords(str_replace('-', ' ', $cat)).' assistant',
                    'organisation' => 'Previous employer '.($i + 1),
                    'work_category_id' => $categories[$cat],
                    'started_on' => now()->subMonths($months + 6)->toDateString(),
                    'ended_on' => now()->subMonths(max(1, $months - 6))->toDateString(),
                    'is_current' => false,
                    'summary' => 'Short-term and shift-based work.',
                ]);
            }

            // Availability: every day for the next four weeks, daytime and evening.
            foreach (range(0, 6) as $day) {
                WorkerAvailability::create([
                    'worker_profile_id' => $profile->id,
                    'kind' => WorkerAvailability::KIND_RECURRING,
                    'day_of_week' => $day,
                    'start_time' => '06:00',
                    'end_time' => '23:59',
                    'is_available' => true,
                ]);
            }

            if ($verification !== VerificationStatus::Unverified) {
                WorkerDocument::create([
                    'worker_profile_id' => $profile->id,
                    'type' => DocumentType::NationalId->value,
                    'title' => 'National ID (NIDA)',
                    'file_path' => 'worker-documents/demo/'.Str::uuid().'.pdf',
                    'original_name' => 'national-id.pdf',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => random_int(180000, 900000),
                    'reference_number' => (string) random_int(10000000, 99999999).random_int(1000, 9999),
                    'status' => $verification === VerificationStatus::Verified
                        ? DocumentStatus::Verified->value
                        : DocumentStatus::Pending->value,
                    'reviewed_at' => $verification === VerificationStatus::Verified ? now()->subDays(28) : null,
                ]);
            }

            $profiles[] = $profile;
        }

        return $profiles;
    }

    /** @return array<int,StaffingRequest> */
    private function staffingRequests(array $employers, $locations, $categories, $workTypes): array
    {
        $definitions = [
            ['coastal', 'Event Support Assistant', 'events', 'shift-based', 'dar-es-salaam', 'Masaki', 3, '16:00', '22:00', 8, 45000, PayBasis::PerShift,
                'Coastal Events TZ requires event support assistants for a corporate evening function at a venue in Masaki. The team supports guest registration, directing guests to seating, assisting the catering team with service, and helping the venue crew clear tables at the end of the event.'],
            ['coastal', 'Registration Desk Helper', 'events', 'shift-based', 'dar-es-salaam', 'Mlimani City', 4, '08:00', '15:00', 4, 6000, PayBasis::PerHour,
                'Staff the registration desk for a two-day conference. Check delegates in against the attendee list, issue badges and direct guests to the correct hall. Comfortable spoken English and Kiswahili is important for this role.'],
            ['zanfast', 'Warehouse Picking & Packing', 'warehousing-logistics', 'casual-daily', 'dar-es-salaam', 'Ubungo', 2, '07:00', '16:00', 12, 60000, PayBasis::PerDay,
                'Cover a dispatch peak at the Ubungo distribution centre. Pick items against a manifest, pack cartons securely and stage them for the outbound bays. Safety boots are provided on arrival and a full briefing is given at the start of the day.'],
            ['zanfast', 'Container Offloading Crew', 'warehousing-logistics', 'temporary', 'mwanza', 'Nyamagana', 6, '06:30', '15:30', 10, 55000, PayBasis::PerDay,
                'Offload inbound containers at the Mwanza depot across a busy week. Work is physical and done in a team of ten with a supervisor on site throughout. Previous warehouse experience is helpful but full instruction is given.'],
            ['bahari', 'Banqueting Waiter', 'hospitality', 'shift-based', 'zanzibar-city', 'Stone Town', 5, '17:00', '23:30', 6, 40000, PayBasis::PerShift,
                'Serve at a banqueting function in the hotel ballroom. Duties include setting tables, plated service, clearing between courses and resetting the room afterwards. Black trousers and closed black shoes are required.'],
            ['bahari', 'Housekeeping Support', 'hospitality', 'part-time', 'zanzibar-city', 'Stone Town', 8, '08:00', '14:00', 4, 5500, PayBasis::PerHour,
                'Support the housekeeping team through a busy season. Service guest rooms to the hotel standard, restock amenities and report maintenance issues. Training on the hotel standard is given on the first shift.'],
            ['coastal', 'Post-Event Cleaning Crew', 'cleaning', 'casual-daily', 'dar-es-salaam', 'Oysterbay', 6, '22:00', '02:00', 6, 38000, PayBasis::PerShift,
                'Clear and clean a marquee venue immediately after a corporate function. Stack furniture, bag waste, sweep and mop the floor and leave the site ready for handover. Transport home is arranged for the crew.'],
            ['zanfast', 'Stock Count Assistant', 'warehousing-logistics', 'temporary', 'dar-es-salaam', 'Ubungo', 10, '09:00', '17:00', 5, 7000, PayBasis::PerHour,
                'Take part in a scheduled stock count across the Ubungo warehouse. Count and record items on a handheld device, flag discrepancies to the supervisor and help reconcile the final figures. Careful, accurate work is essential.'],
        ];

        $requests = [];
        $admin = User::where('role', UserRole::Admin->value)->first();

        foreach ($definitions as $i => [$employerKey, $title, $category, $workType, $location, $area, $daysAhead, $start, $end, $headcount, $pay, $basis, $description]) {
            $employer = $employers[$employerKey];

            if (! $employer->isApproved()) {
                continue;
            }

            $endsNextDay = $end < $start;

            $request = StaffingRequest::create([
                'reference' => 'SR-'.now()->format('Y').'-'.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                'employer_id' => $employer->id,
                'employer_branch_id' => $employer->branches()->first()?->id,
                'created_by' => $employer->owner_user_id,
                'title' => $title,
                'work_category_id' => $categories[$category],
                'work_type_id' => $workTypes[$workType],
                'description' => $description,
                'location_id' => $locations[$location],
                'area' => $area,
                'work_date' => now()->addDays($daysAhead)->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'ends_next_day' => $endsNextDay,
                'headcount' => $headcount,
                'min_experience_months' => [0, 6, 12][$i % 3],
                'pay_amount' => $pay,
                'pay_basis' => $basis->value,
                'instructions' => 'Report to the site supervisor fifteen minutes before the shift begins. Bring your ShiftLink TZ booking reference.',
                'status' => StaffingRequestStatus::Requested->value,
                'moderation_status' => ModerationStatus::Approved->value,
                'moderated_by' => $admin?->id,
                'moderated_at' => now()->subDays(2),
                'submitted_at' => now()->subDays(3),
                'published_at' => now()->subDays(2),
            ]);

            $skills = Skill::where('work_category_id', $categories[$category])->limit(4)->pluck('id')->values();

            // Integer keys must not be renumbered, so the arrays are unioned
            // rather than merged through the collection helper.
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

            StaffingRequestRequirement::create([
                'staffing_request_id' => $request->id,
                'kind' => StaffingRequestRequirement::KIND_OTHER,
                'description' => 'Punctual, presentable and able to work as part of a team',
                'is_mandatory' => true,
            ]);

            $requests[] = $request;
        }

        // One draft awaiting moderation, so the admin queue is not empty.
        $draft = StaffingRequest::create([
            'reference' => 'SR-'.now()->format('Y').'-2001',
            'employer_id' => $employers['coastal']->id,
            'employer_branch_id' => $employers['coastal']->branches()->first()?->id,
            'created_by' => $employers['coastal']->owner_user_id,
            'title' => 'Exhibition Setup Crew',
            'work_category_id' => $categories['events'],
            'work_type_id' => $workTypes['casual-daily'],
            'description' => 'Set up exhibition stands ahead of a three-day trade show. Assemble modular stands, position furniture and lay cabling under the direction of the site manager.',
            'location_id' => $locations['dar-es-salaam'],
            'area' => 'Mikocheni',
            'work_date' => now()->addDays(12)->toDateString(),
            'start_time' => '07:00',
            'end_time' => '17:00',
            'headcount' => 6,
            'pay_amount' => 50000,
            'pay_basis' => PayBasis::PerDay->value,
            'status' => StaffingRequestStatus::PendingModeration->value,
            'moderation_status' => ModerationStatus::Pending->value,
            'submitted_at' => now()->subHours(6),
        ]);

        $draft->skills()->sync(
            Skill::where('work_category_id', $categories['events'])->limit(2)->pluck('id')->values()
                ->mapWithKeys(fn ($id) => [$id => ['is_required' => true]])->all()
        );

        return $requests;
    }

    /**
     * Drives a handful of requests through the real workflow so the demo
     * database contains genuine bookings, attendance, earnings and ratings.
     */
    private function lifecycle(array $requests, array $workers, array $employers): void
    {
        $applications = app(ApplicationService::class);
        $bookings = app(BookingService::class);
        $attendance = app(AttendanceService::class);
        $ratings = app(RatingService::class);

        foreach ($requests as $index => $request) {
            $ready = collect($workers)->filter(fn (WorkerProfile $w) => $w->isMatchReady());

            // The first demo worker always takes part in the two requests that
            // run end to end, so the demonstration account has a real booking,
            // attendance, earnings and a rating rather than a random selection.
            $primary = $ready->first();

            // Requests 0 and 2 belong to different companies and are run all
            // the way through, so both demo employer accounts end up with a
            // completed booking, an approved attendance record and a rating.
            $completesFully = in_array($index, [0, 2], true);

            // The first demo worker also takes the shift that is in progress,
            // so their app shows a live check-in / check-out screen.
            $needsPrimary = $completesFully || $index === 4;

            // The last request is deliberately left open to the first demo
            // worker, so there is always a shift they can still apply for.
            $reservedForPrimary = $index === array_key_last($requests);

            $candidates = match (true) {
                $needsPrimary && (bool) $primary => $ready
                    ->reject(fn (WorkerProfile $w) => $w->is($primary))
                    ->shuffle()
                    ->prepend($primary)
                    ->take(min(4, $request->headcount)),
                $reservedForPrimary && (bool) $primary => $ready
                    ->reject(fn (WorkerProfile $w) => $w->is($primary))
                    ->shuffle()
                    ->take(min(4, $request->headcount)),
                default => $ready->shuffle()->take(min(4, $request->headcount)),
            };

            $created = [];

            foreach ($candidates as $worker) {
                try {
                    $created[] = $applications->apply($worker, $request, 'I am available for this shift and have done similar work before.');
                } catch (\Throwable $e) {
                    // A worker may already have applied; skip quietly.
                }
            }

            if ($created === []) {
                continue;
            }

            $actor = $request->employer->owner;

            // Shortlist everyone who applied to the first few requests.
            if ($index < 4) {
                foreach ($created as $application) {
                    $applications->changeStatus($application, ApplicationStatus::Shortlisted, $actor, 'Shortlisted during demo seeding');
                }
            }

            // Book, work and approve these requests end to end.
            if ($completesFully) {
                // Only applications still in a confirmable state are offered,
                // and never more than the places that remain.
                $confirmable = collect($created)
                    ->map(fn ($application) => $application->fresh())
                    ->filter(fn ($application) => $application->status->isOpen())
                    ->take(min(2, $request->fresh()->positionsRemaining()));

                if ($confirmable->isEmpty()) {
                    continue;
                }

                $confirmed = $bookings->confirmTeam(
                    $request,
                    $confirmable->pluck('id')->all(),
                    $actor,
                    'Report to the site supervisor at the main entrance.'
                );

                foreach ($confirmed as $position => $booking) {
                    // The second worker on the second completed request stops
                    // at check-out, so the employer attendance queue has a real
                    // record waiting for a decision.
                    $stopAtCheckOut = $index === 2 && $position === 1;

                    // Move the shift into the past so attendance can complete.
                    $booking->forceFill([
                        'scheduled_start' => now()->subDays(3)->setTime(9, 0),
                        'scheduled_end' => now()->subDays(3)->setTime(17, 0),
                    ])->save();

                    $booking->attendance->forceFill([
                        'planned_start' => $booking->scheduled_start,
                        'planned_end' => $booking->scheduled_end,
                    ])->save();

                    $worker = $booking->workerProfile;

                    $attendance->checkIn($booking, $worker->user, 'Arrived on site.');
                    $booking->attendance->forceFill(['checked_in_at' => now()->subDays(3)->setTime(8, 56)])->save();

                    $attendance->checkOut($booking->fresh('attendance'), $worker->user, 30, 'Shift complete.');
                    $record = $booking->fresh('attendance')->attendance;
                    $record->forceFill(['checked_out_at' => now()->subDays(3)->setTime(17, 8)])->save();
                    $record->forceFill(['recorded_hours' => $record->computeRecordedHours()])->save();

                    if ($stopAtCheckOut) {
                        continue;
                    }

                    $attendance->approve($record->fresh(), $actor, $record->recorded_hours, 'Times confirmed against the site log.');

                    // The first completed request is rated by both sides. The
                    // second is deliberately left unrated so the "rate your
                    // worker" and "rate your employer" screens have real work
                    // waiting on them.
                    if ($index === 0) {
                        $booking = $booking->fresh();

                        $ratings->rate($booking, $actor, RaterRole::Employer, 5, [
                            'punctuality' => 5, 'professionalism' => 5, 'communication' => 4,
                        ], 'Arrived early and worked well with the team.', true);

                        $ratings->rate($booking, $worker->user, RaterRole::Worker, 5, [
                            'communication' => 5, 'professionalism' => 5,
                        ], 'Clear instructions and the shift ran exactly as described.', true);
                    }
                }
            }

            // A different request part-booked, with the shift still ahead, so
            // the upcoming-shift screens have real data too.
            if ($index === 3) {
                $bookings->confirmTeam(
                    $request,
                    collect($created)->take(1)->pluck('id')->all(),
                    $actor,
                    'Bring photo ID for site access.'
                );
            }

            // One shift happening right now, with the worker checked in, so the
            // live check-in / check-out screen has a running shift to show.
            if ($index === 4) {
                $inProgress = $bookings->confirmTeam(
                    $request,
                    collect($created)
                        ->sortByDesc(fn ($a) => $primary && $a->worker_profile_id === $primary->id)
                        ->take(1)->pluck('id')->all(),
                    $actor,
                    'Report to the duty manager at the staff entrance.'
                )->first();

                if ($inProgress) {
                    $inProgress->forceFill([
                        'scheduled_start' => now()->subHours(4)->startOfHour(),
                        'scheduled_end' => now()->addHours(3)->startOfHour(),
                    ])->save();

                    $inProgress->attendance->forceFill([
                        'planned_start' => $inProgress->scheduled_start,
                        'planned_end' => $inProgress->scheduled_end,
                    ])->save();

                    $attendance->checkIn(
                        $inProgress->fresh('attendance'),
                        $inProgress->workerProfile->user,
                        'Arrived and briefed.'
                    );

                    $inProgress->attendance->forceFill([
                        'checked_in_at' => now()->subHours(4)->addMinutes(4),
                    ])->save();
                }
            }
        }
    }

    /**
     * One worker whose verification was refused, so the approved "Verification
     * rejected" state has a real record behind it. The columns written here are
     * the same ones the administrator's decision writes.
     */
    private function rejectedVerification(array $workers): void
    {
        $admin = User::where('role', UserRole::Admin->value)->first();

        $profile = collect($workers)->first(
            fn (WorkerProfile $w) => $w->verification_status === VerificationStatus::Unverified
                && $w->bookings()->doesntExist()
        );

        if (! $profile || ! $admin) {
            return;
        }

        $profile->forceFill([
            'verification_status' => VerificationStatus::Rejected->value,
            'verification_submitted_at' => now()->subDays(4),
            'verified_at' => null,
            'verified_by' => $admin->id,
            'verification_notes' => 'The photograph of the national ID is too blurred to read the number. '
                .'Please upload a clear picture taken in good light, with all four corners visible.',
        ])->save();

        $profile->documents()->update([
            'status' => DocumentStatus::Rejected->value,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subDays(3),
            'review_notes' => 'Not legible.',
        ]);

        app(AuditLogger::class)->log(
            action: AuditAction::WorkerVerificationRejected,
            entity: $profile,
            summary: 'Verification rejected for '.$profile->user->name,
            before: ['verification_status' => VerificationStatus::Unverified->value],
            after: ['verification_status' => VerificationStatus::Rejected->value],
            actor: $admin,
        );
    }

    private function complaints(array $workers): void
    {
        // Prefer the first demo worker, who always completes a booking, so the
        // case is attached to a real shift both parties can see.
        $worker = collect($workers)->first(fn ($w) => $w->bookings()->exists());
        $booking = $worker?->bookings()->with('employer')->first();

        if (! $worker || ! $booking) {
            return;
        }

        $complaint = Complaint::create([
            'reference' => 'CS-'.now()->format('Y').'-0001',
            'complainant_id' => $worker->user_id,
            'respondent_id' => $booking->employer->owner_user_id,
            'booking_id' => $booking->id,
            'staffing_request_id' => $booking->staffing_request_id,
            'category' => ComplaintCategory::Attendance->value,
            'subject' => 'Check-out time recorded earlier than the shift ended',
            'description' => 'The shift ran fifteen minutes past the scheduled end while we finished clearing the venue, but the approved hours do not appear to include that time.',
            'priority' => ComplaintPriority::Normal->value,
            'status' => ComplaintStatus::UnderReview->value,
            'assigned_to' => User::where('role', UserRole::Admin->value)->value('id'),
        ]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'user_id' => $worker->user_id,
            'kind' => ComplaintUpdate::KIND_NOTE,
            'body' => $complaint->description,
        ]);
    }
}
