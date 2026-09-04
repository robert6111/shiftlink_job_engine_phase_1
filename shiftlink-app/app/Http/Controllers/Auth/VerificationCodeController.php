<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\VerificationCode;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The OTP step. The screen is fully wired; whether the code actually reaches a
 * phone depends on the configured channel. With no SMS provider contracted for
 * Phase 1 the code is written to the application log and, outside production,
 * shown on screen so the flow can be completed and tested honestly.
 */
class VerificationCodeController extends Controller
{
    public function __construct(private readonly VerificationCodeService $codes) {}

    public function create(Request $request): View|RedirectResponse
    {
        $context = $request->session()->get('verification');

        if (! $context) {
            return redirect()->route('auth.login');
        }

        // Keep the context alive across a failed attempt.
        $request->session()->keep('verification');

        return view('auth.verify-code', [
            'destination' => $context['destination'],
            'purpose' => $context['purpose'],
            'delivered' => $context['delivered'] ?? false,
            'channel' => $context['channel'] ?? 'log',
            'debugCode' => $context['debug_code'] ?? null,
            'hasSmsProvider' => $this->codes->hasSmsProvider(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $context = $request->session()->get('verification');

        if (! $context) {
            return redirect()->route('auth.login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:'.config('shiftlink.otp.length', 6)],
        ], [
            'code.digits' => 'Enter the '.config('shiftlink.otp.length', 6).'-digit code exactly as it was sent.',
        ]);

        $record = $this->codes->verify(
            $context['destination'],
            $context['purpose'],
            $validated['code']
        );

        if (! $record) {
            $request->session()->keep('verification');

            throw ValidationException::withMessages([
                'code' => 'That code is not correct, or it has expired. Request a new one.',
            ]);
        }

        $user = Auth::user() ?? $record->user;

        if (! $user) {
            return redirect()->route('auth.login');
        }

        $field = filter_var($context['destination'], FILTER_VALIDATE_EMAIL)
            ? 'email_verified_at'
            : 'phone_verified_at';

        $user->forceFill([$field => now()])->save();

        if (! Auth::check()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $request->session()->forget('verification');

        return redirect()
            ->route($user->role->homeRoute())
            ->with('status', 'Your account is verified. Welcome to ShiftLink TZ.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $context = $request->session()->get('verification');

        if (! $context) {
            return redirect()->route('auth.login');
        }

        $issued = $this->codes->issue(
            $context['destination'],
            $context['purpose'],
            Auth::user()
        );

        return redirect()
            ->route('auth.verify')
            ->with('verification', [
                'destination' => $context['destination'],
                'purpose' => $context['purpose'],
                'delivered' => $issued['delivered'],
                'channel' => $issued['channel'],
                'debug_code' => $issued['debug_code'],
            ])
            ->with('status', 'A new verification code has been issued.');
    }
}
