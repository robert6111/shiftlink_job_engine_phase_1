<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Employer;
use App\Http\Controllers\PublicSite;
use App\Http\Controllers\Worker;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
| Anonymous visitors browse, search and read. They never receive a match
| percentage, a personalised feed or any worker-specific score.
*/

Route::get('/', [PublicSite\HomeController::class, 'index'])->name('public.home');
Route::get('/find-work', [PublicSite\FindWorkController::class, 'index'])->name('public.find-work');
Route::get('/find-work/results', [PublicSite\FindWorkController::class, 'results'])->name('public.search');
Route::get('/shifts/{staffingRequest:reference}', [PublicSite\FindWorkController::class, 'show'])->name('public.shift');
Route::get('/hire-workers', [PublicSite\PagesController::class, 'hireWorkers'])->name('public.hire-workers');
Route::get('/how-it-works', [PublicSite\PagesController::class, 'howItWorks'])->name('public.how-it-works');
Route::get('/industries', [PublicSite\PagesController::class, 'industries'])->name('public.industries');
Route::get('/pricing', [PublicSite\PagesController::class, 'pricing'])->name('public.pricing');
Route::get('/help', [PublicSite\PagesController::class, 'help'])->name('public.help');
Route::get('/get-started', [PublicSite\PagesController::class, 'getStarted'])->name('public.get-started');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'create'])->name('auth.login');
    Route::post('/login', [Auth\LoginController::class, 'store'])
        ->middleware('throttle:login')->name('auth.login.attempt');

    Route::get('/register', fn () => redirect()->route('public.get-started'));
    Route::get('/register/worker', [Auth\RegisterWorkerController::class, 'create'])->name('auth.register.worker');
    Route::post('/register/worker', [Auth\RegisterWorkerController::class, 'store'])
        ->middleware('throttle:register')->name('auth.register.worker.store');

    Route::get('/register/employer', [Auth\RegisterEmployerController::class, 'create'])->name('auth.register.employer');
    Route::post('/register/employer', [Auth\RegisterEmployerController::class, 'store'])
        ->middleware('throttle:register')->name('auth.register.employer.store');

    Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('auth.password.request');
    Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])
        ->middleware('throttle:otp')->name('auth.password.email');
    Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('auth.password.reset');
    Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->name('auth.password.update');
});

Route::get('/verify-code', [Auth\VerificationCodeController::class, 'create'])->name('auth.verify');
Route::post('/verify-code', [Auth\VerificationCodeController::class, 'store'])
    ->middleware('throttle:otp')->name('auth.verify.check');
Route::post('/verify-code/resend', [Auth\VerificationCodeController::class, 'resend'])
    ->middleware('throttle:otp')->name('auth.verify.resend');

Route::post('/logout', [Auth\LoginController::class, 'destroy'])->middleware('auth')->name('auth.logout');

/*
|--------------------------------------------------------------------------
| Worker PWA
|--------------------------------------------------------------------------
*/

Route::get('/worker/manifest.webmanifest', [Worker\PwaController::class, 'manifest'])->name('worker.manifest');

Route::prefix('worker')->name('worker.')->middleware(['auth', 'active', 'role:worker'])->group(function () {
    Route::get('/', [Worker\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [Worker\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Worker\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/skills', [Worker\SkillsController::class, 'edit'])->name('skills.edit');
    Route::put('/skills', [Worker\SkillsController::class, 'update'])->name('skills.update');
    Route::post('/experience', [Worker\SkillsController::class, 'storeExperience'])->name('experience.store');
    Route::delete('/experience/{experience}', [Worker\SkillsController::class, 'destroyExperience'])->name('experience.destroy');

    Route::get('/documents', [Worker\DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [Worker\DocumentController::class, 'store'])
        ->middleware('throttle:uploads')->name('documents.store');
    Route::get('/documents/{document}/download', [Worker\DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [Worker\DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::post('/documents/submit', [Worker\DocumentController::class, 'submitForVerification'])->name('documents.submit');

    Route::get('/availability', [Worker\AvailabilityController::class, 'index'])->name('availability.index');
    Route::post('/availability', [Worker\AvailabilityController::class, 'store'])->name('availability.store');
    Route::delete('/availability/{availability}', [Worker\AvailabilityController::class, 'destroy'])->name('availability.destroy');

    Route::get('/recommended', [Worker\RecommendedController::class, 'index'])->name('recommended');
    Route::get('/shifts/{staffingRequest:reference}', [Worker\ShiftController::class, 'show'])->name('shift.show');
    Route::post('/shifts/{staffingRequest:reference}/apply', [Worker\ShiftController::class, 'apply'])->name('shift.apply');

    Route::get('/applications', [Worker\ApplicationController::class, 'index'])->name('applications');
    Route::get('/applications/{application}/submitted', [Worker\ShiftController::class, 'submitted'])->name('applications.submitted');
    Route::post('/applications/{application}/withdraw', [Worker\ApplicationController::class, 'withdraw'])->name('applications.withdraw');

    Route::get('/schedule', [Worker\ScheduleController::class, 'index'])->name('schedule');
    Route::get('/bookings/{booking:reference}', [Worker\ScheduleController::class, 'show'])->name('booking.show');
    Route::post('/bookings/{booking:reference}/check-in', [Worker\AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/bookings/{booking:reference}/check-out', [Worker\AttendanceController::class, 'checkOut'])->name('attendance.check-out');

    Route::get('/earnings', [Worker\EarningsController::class, 'index'])->name('earnings');

    Route::get('/messages', [Worker\MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [Worker\MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [Worker\MessageController::class, 'store'])
        ->middleware('throttle:messages')->name('messages.store');

    Route::get('/notifications', [Worker\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [Worker\NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/ratings', [Worker\RatingController::class, 'index'])->name('ratings.index');
    Route::post('/bookings/{booking:reference}/rate', [Worker\RatingController::class, 'store'])->name('ratings.store');

    Route::get('/account', [Worker\AccountController::class, 'index'])->name('account');
    Route::put('/account', [Worker\AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [Worker\AccountController::class, 'updatePassword'])->name('account.password');
    Route::put('/account/notifications', [Worker\AccountController::class, 'updateNotifications'])->name('account.notifications');
});

/*
|--------------------------------------------------------------------------
| Employer portal
|--------------------------------------------------------------------------
*/

Route::prefix('employer')->name('employer.')->middleware(['auth', 'active', 'role:employer'])->group(function () {
    // Company registration is reachable before a company record exists.
    Route::get('/register', [Employer\CompanyRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [Employer\CompanyRegistrationController::class, 'store'])->name('register.store');

    Route::get('/', [Employer\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [Employer\DashboardController::class, 'search'])->name('search');

    // Staffing requests
    Route::get('/requests', [Employer\StaffingRequestController::class, 'index'])
        ->middleware('employer.can:requests.view')->name('requests.index');
    Route::get('/requests/create', [Employer\StaffingRequestController::class, 'create'])
        ->middleware(['employer.approved', 'employer.can:requests.manage'])->name('requests.create');
    Route::post('/requests', [Employer\StaffingRequestController::class, 'store'])
        ->middleware(['employer.approved', 'employer.can:requests.manage'])->name('requests.store');
    Route::get('/requests/{staffingRequest:reference}', [Employer\StaffingRequestController::class, 'show'])
        ->middleware('employer.can:requests.view')->name('requests.show');
    Route::get('/requests/{staffingRequest:reference}/edit', [Employer\StaffingRequestController::class, 'edit'])
        ->middleware('employer.can:requests.manage')->name('requests.edit');
    Route::put('/requests/{staffingRequest:reference}', [Employer\StaffingRequestController::class, 'update'])
        ->middleware('employer.can:requests.manage')->name('requests.update');
    Route::post('/requests/{staffingRequest:reference}/submit', [Employer\StaffingRequestController::class, 'submit'])
        ->middleware(['employer.approved', 'employer.can:requests.manage'])->name('requests.submit');
    Route::post('/requests/{staffingRequest:reference}/cancel', [Employer\StaffingRequestController::class, 'cancel'])
        ->middleware('employer.can:requests.manage')->name('requests.cancel');

    // Candidate matching
    Route::get('/matches', [Employer\CandidateController::class, 'index'])
        ->middleware('employer.can:candidates.view')->name('matches.index');
    Route::get('/requests/{staffingRequest:reference}/matches', [Employer\CandidateController::class, 'show'])
        ->middleware('employer.can:candidates.view')->name('matches.show');
    Route::get('/requests/{staffingRequest:reference}/candidates/{workerProfile}', [Employer\CandidateController::class, 'profile'])
        ->middleware('employer.can:candidates.view')->name('candidates.show');
    Route::post('/requests/{staffingRequest:reference}/candidates/{workerProfile}/invite', [Employer\CandidateController::class, 'invite'])
        ->middleware(['employer.approved', 'employer.can:applications.manage'])->name('candidates.invite');

    // Applications and shortlist
    Route::get('/applications', [Employer\ApplicationController::class, 'index'])
        ->middleware('employer.can:requests.view')->name('applications.index');
    Route::get('/requests/{staffingRequest:reference}/applications', [Employer\ApplicationController::class, 'show'])
        ->middleware('employer.can:requests.view')->name('applications.show');
    Route::post('/applications/{application}/shortlist', [Employer\ApplicationController::class, 'shortlist'])
        ->middleware('employer.can:applications.manage')->name('applications.shortlist');
    Route::delete('/applications/{application}/shortlist', [Employer\ApplicationController::class, 'unshortlist'])
        ->middleware('employer.can:applications.manage')->name('applications.unshortlist');
    Route::post('/applications/{application}/status', [Employer\ApplicationController::class, 'updateStatus'])
        ->middleware('employer.can:applications.manage')->name('applications.status');

    // Confirm team and bookings
    Route::get('/requests/{staffingRequest:reference}/confirm', [Employer\BookingController::class, 'confirm'])
        ->middleware(['employer.approved', 'employer.can:bookings.manage'])->name('bookings.confirm');
    Route::post('/requests/{staffingRequest:reference}/confirm', [Employer\BookingController::class, 'store'])
        ->middleware(['employer.approved', 'employer.can:bookings.manage'])->name('bookings.store');
    Route::get('/requests/{staffingRequest:reference}/booked', [Employer\BookingController::class, 'confirmed'])
        ->middleware('employer.can:bookings.view')->name('bookings.confirmed');
    Route::get('/bookings', [Employer\BookingController::class, 'index'])
        ->middleware('employer.can:bookings.view')->name('bookings.index');
    Route::get('/bookings/{booking:reference}', [Employer\BookingController::class, 'show'])
        ->middleware('employer.can:bookings.view')->name('bookings.show');
    Route::post('/bookings/{booking:reference}/cancel', [Employer\BookingController::class, 'cancel'])
        ->middleware('employer.can:bookings.manage')->name('bookings.cancel');

    // Attendance
    Route::get('/attendance', [Employer\AttendanceController::class, 'index'])
        ->middleware('employer.can:attendance.approve')->name('attendance.index');
    Route::post('/attendance/{attendance}/approve', [Employer\AttendanceController::class, 'approve'])
        ->middleware(['employer.approved', 'employer.can:attendance.approve'])->name('attendance.approve');
    Route::post('/attendance/{attendance}/correction', [Employer\AttendanceController::class, 'requestCorrection'])
        ->middleware(['employer.approved', 'employer.can:attendance.approve'])->name('attendance.correction');

    // Messages
    Route::get('/messages', [Employer\MessageController::class, 'index'])
        ->middleware('employer.can:messages.view')->name('messages.index');
    Route::get('/messages/{conversation}', [Employer\MessageController::class, 'show'])
        ->middleware('employer.can:messages.view')->name('messages.show');
    Route::post('/messages/{conversation}', [Employer\MessageController::class, 'store'])
        ->middleware(['employer.can:messages.send', 'throttle:messages'])->name('messages.store');
    Route::post('/workers/{workerProfile}/message', [Employer\MessageController::class, 'start'])
        ->middleware('employer.can:messages.send')->name('messages.start');

    // Talent pool
    Route::get('/talent', [Employer\TalentPoolController::class, 'index'])
        ->middleware('employer.can:talent.view')->name('talent.index');
    Route::post('/talent', [Employer\TalentPoolController::class, 'store'])
        ->middleware('employer.can:talent.manage')->name('talent.store');
    Route::delete('/talent/{entry}', [Employer\TalentPoolController::class, 'destroy'])
        ->middleware('employer.can:talent.manage')->name('talent.destroy');

    // Reports, costs and invoices
    Route::get('/reports', [Employer\ReportController::class, 'index'])
        ->middleware('employer.can:reports.view')->name('reports.index');
    Route::get('/costs', [Employer\CostController::class, 'index'])
        ->middleware('employer.can:costs.view')->name('costs.index');
    Route::post('/costs/invoices', [Employer\CostController::class, 'createInvoice'])
        ->middleware('employer.can:costs.manage')->name('costs.invoice');
    Route::post('/costs/invoices/{invoice:reference}/status', [Employer\CostController::class, 'updateInvoiceStatus'])
        ->middleware('employer.can:costs.manage')->name('costs.invoice.status');

    // Company, branches, team
    Route::get('/company', [Employer\CompanyController::class, 'edit'])->name('company.edit');
    Route::put('/company', [Employer\CompanyController::class, 'update'])
        ->middleware('employer.can:company.manage')->name('company.update');

    Route::get('/branches', [Employer\BranchController::class, 'index'])->name('branches.index');
    Route::post('/branches', [Employer\BranchController::class, 'store'])
        ->middleware('employer.can:branches.manage')->name('branches.store');
    Route::put('/branches/{branch}', [Employer\BranchController::class, 'update'])
        ->middleware('employer.can:branches.manage')->name('branches.update');
    Route::delete('/branches/{branch}', [Employer\BranchController::class, 'destroy'])
        ->middleware('employer.can:branches.manage')->name('branches.destroy');

    Route::get('/team', [Employer\TeamController::class, 'index'])
        ->middleware('employer.can:team.manage')->name('team.index');
    Route::post('/team', [Employer\TeamController::class, 'store'])
        ->middleware('employer.can:team.manage')->name('team.store');
    Route::put('/team/{member}', [Employer\TeamController::class, 'update'])
        ->middleware('employer.can:team.manage')->name('team.update');
    Route::delete('/team/{member}', [Employer\TeamController::class, 'destroy'])
        ->middleware('employer.can:team.manage')->name('team.destroy');

    // Ratings and notifications
    Route::get('/ratings', [Employer\RatingController::class, 'index'])
        ->middleware('employer.can:ratings.manage')->name('ratings.index');
    Route::get('/bookings/{booking:reference}/rate', [Employer\RatingController::class, 'create'])
        ->middleware('employer.can:ratings.manage')->name('ratings.create');
    Route::post('/bookings/{booking:reference}/rate', [Employer\RatingController::class, 'store'])
        ->middleware('employer.can:ratings.manage')->name('ratings.store');

    Route::get('/notifications', [Employer\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [Employer\NotificationController::class, 'markRead'])->name('notifications.read');
});

/*
|--------------------------------------------------------------------------
| Admin portal
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/', [Admin\OverviewController::class, 'index'])->name('overview');
    Route::get('/search', [Admin\OverviewController::class, 'search'])->name('search');
    Route::get('/notifications', [Admin\OverviewController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read', [Admin\OverviewController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::get('/verifications', [Admin\WorkerVerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{workerProfile}', [Admin\WorkerVerificationController::class, 'show'])->name('verifications.show');
    Route::post('/verifications/{workerProfile}/decide', [Admin\WorkerVerificationController::class, 'decide'])->name('verifications.decide');
    Route::post('/documents/{document}/review', [Admin\WorkerVerificationController::class, 'reviewDocument'])->name('documents.review');
    Route::get('/documents/{document}/download', [Admin\WorkerVerificationController::class, 'download'])->name('documents.download');

    Route::get('/employers', [Admin\EmployerApprovalController::class, 'index'])->name('employers.index');
    Route::get('/employers/{employer}', [Admin\EmployerApprovalController::class, 'show'])->name('employers.show');
    Route::post('/employers/{employer}/decide', [Admin\EmployerApprovalController::class, 'decide'])->name('employers.decide');

    Route::get('/moderation', [Admin\ModerationController::class, 'index'])->name('moderation.index');
    Route::get('/moderation/{staffingRequest:reference}', [Admin\ModerationController::class, 'show'])->name('moderation.show');
    Route::post('/moderation/{staffingRequest:reference}/decide', [Admin\ModerationController::class, 'decide'])->name('moderation.decide');

    Route::get('/matching/rules', [Admin\MatchingController::class, 'rules'])->name('matching.rules');
    Route::get('/matching/history', [Admin\MatchingController::class, 'history'])->name('matching.history');
    Route::get('/matching/history/{history}', [Admin\MatchingController::class, 'historyDetail'])->name('matching.history.show');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');

    Route::get('/complaints', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/{complaint:reference}', [Admin\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{complaint:reference}/notes', [Admin\ComplaintController::class, 'addNote'])->name('complaints.note');
    Route::post('/complaints/{complaint:reference}/assign', [Admin\ComplaintController::class, 'assign'])->name('complaints.assign');
    Route::post('/complaints/{complaint:reference}/resolve', [Admin\ComplaintController::class, 'resolve'])->name('complaints.resolve');

    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');

    Route::get('/notification-events', [Admin\NotificationEventController::class, 'index'])->name('notification-events.index');
    Route::put('/notification-events/{event:key}', [Admin\NotificationEventController::class, 'update'])->name('notification-events.update');

    Route::get('/audit', [Admin\AuditLogController::class, 'index'])->name('audit.index');

    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('/admin-users', [Admin\AdminUserController::class, 'index'])->name('admin-users.index');
    Route::post('/admin-users', [Admin\AdminUserController::class, 'store'])->name('admin-users.store');
    Route::put('/admin-users/{user}', [Admin\AdminUserController::class, 'update'])->name('admin-users.update');

    Route::get('/status', [Admin\SystemStatusController::class, 'index'])->name('status');
});

/*
|--------------------------------------------------------------------------
| Shared authenticated actions
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/complaints/new', [\App\Http\Controllers\ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [\App\Http\Controllers\ComplaintController::class, 'store'])->name('complaints.store');
    Route::get('/complaints/{complaint:reference}', [\App\Http\Controllers\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{complaint:reference}/reply', [\App\Http\Controllers\ComplaintController::class, 'reply'])->name('complaints.reply');
    Route::get('/complaints/{complaint:reference}/evidence/{evidence}', [\App\Http\Controllers\ComplaintController::class, 'evidence'])->name('complaints.evidence');
});
