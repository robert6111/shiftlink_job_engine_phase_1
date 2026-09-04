<?php

namespace App\Http\Controllers\Worker;

use App\Enums\NotificationEventKey;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\NotificationPreference;
use App\Services\Notifications\ChannelRegistry;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly ChannelRegistry $channels) {}

    public function index(Request $request): View
    {
        $profile = $this->profile();
        $user = $request->user();

        $events = collect(NotificationEventKey::cases())
            ->filter(fn (NotificationEventKey $e) => $e->audience() === UserRole::Worker);

        $preferences = NotificationPreference::where('user_id', $user->id)
            ->pluck(null, 'event_key');

        return view('worker.account', [
            'profile' => $profile,
            'user' => $user,
            'onboarding' => $this->onboarding($profile),
            'events' => $events,
            'preferences' => $preferences,
            'channels' => $this->channels->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'phone' => Phone::normalise($request->input('phone')),
            'email' => $request->filled('email') ? strtolower(trim($request->input('email'))) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [
                'required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id),
                fn ($attribute, $value, $fail) => Phone::isValidTanzanian($value)
                    ?: $fail('Enter a Tanzanian mobile number, for example 0712 345 678.'),
            ],
        ]);

        $phoneChanged = $user->phone !== $validated['phone'];

        $user->update($validated);

        if ($phoneChanged) {
            // A changed number is unverified until a new code is confirmed.
            $user->forceFill(['phone_verified_at' => null])->save();
        }

        return redirect()
            ->route('worker.account')
            ->with('status', $phoneChanged
                ? 'Account updated. Your new phone number needs verifying again.'
                : 'Account updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'That is not your current password.',
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return redirect()
            ->route('worker.account')
            ->with('status', 'Your password has been changed.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();
        $submitted = $request->input('events', []);

        DB::transaction(function () use ($user, $submitted) {
            foreach (NotificationEventKey::cases() as $event) {
                if ($event->audience() !== UserRole::Worker) {
                    continue;
                }

                $settings = $submitted[$event->value] ?? [];

                NotificationPreference::updateOrCreate(
                    ['user_id' => $user->id, 'event_key' => $event->value],
                    [
                        'in_app' => (bool) ($settings['in_app'] ?? false),
                        'email' => (bool) ($settings['email'] ?? false),
                        // SMS and WhatsApp remain off until a provider exists.
                        'sms' => $this->channels->isAvailable('sms') && (bool) ($settings['sms'] ?? false),
                        'whatsapp' => $this->channels->isAvailable('whatsapp') && (bool) ($settings['whatsapp'] ?? false),
                    ]
                );
            }
        });

        return redirect()
            ->route('worker.account')
            ->with('status', 'Notification settings saved.');
    }
}
