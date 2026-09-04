<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Employer;
use App\Models\StaffingRequest;
use App\Models\TalentPoolEntry;
use App\Models\TalentPoolEntry as TalentPoolEntryModel;
use App\Models\WorkerDocument;
use App\Models\WorkerProfile;
use App\Policies\ApplicationPolicy;
use App\Policies\AttendanceRecordPolicy;
use App\Policies\BookingPolicy;
use App\Policies\ComplaintPolicy;
use App\Policies\ConversationPolicy;
use App\Policies\EmployerPolicy;
use App\Policies\StaffingRequestPolicy;
use App\Policies\TalentPoolEntryPolicy;
use App\Policies\WorkerDocumentPolicy;
use App\Policies\WorkerProfilePolicy;
use App\Support\PortalNavigation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string,class-string> */
    private array $policies = [
        StaffingRequest::class => StaffingRequestPolicy::class,
        Booking::class => BookingPolicy::class,
        AttendanceRecord::class => AttendanceRecordPolicy::class,
        Application::class => ApplicationPolicy::class,
        WorkerProfile::class => WorkerProfilePolicy::class,
        WorkerDocument::class => WorkerDocumentPolicy::class,
        Employer::class => EmployerPolicy::class,
        Conversation::class => ConversationPolicy::class,
        Complaint::class => ComplaintPolicy::class,
        TalentPoolEntry::class => TalentPoolEntryPolicy::class,
    ];

    public function register(): void
    {
        $this->app->singleton(PortalNavigation::class);
    }

    public function boot(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Fail fast in development if a relationship was not eager loaded and
        // if a mass assignment names an attribute that does not exist.
        Model::preventLazyLoading(false);
        Model::preventSilentlyDiscardingAttributes($this->app->isLocal());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        $this->rateLimits();
    }

    private function rateLimits(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by($request->input('identifier').'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);

        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(3)
            ->by($request->input('destination', '').'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
