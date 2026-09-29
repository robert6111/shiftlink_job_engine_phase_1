<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.login', [
            'redirect' => $request->string('redirect')->toString(),
            'role' => $request->string('role')->toString(),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $identifier = $request->string('identifier')->trim()->toString();
        $credentials = $this->credentialsFor($identifier, $request->string('password')->toString());

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'identifier' => 'Those sign-in details do not match our records.',
            ]);
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            $reason = $user->suspension_reason;
            Auth::logout();

            throw ValidationException::withMessages([
                'identifier' => $reason
                    ? 'This account is currently unavailable: '.$reason
                    : 'This account is currently unavailable. Please contact ShiftLink support.',
            ]);
        }

        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $redirect = $this->safeRedirect($request->string('redirect')->toString());

        if ($redirect !== null) {
            return redirect()->to($redirect);
        }

        return redirect()->intended(route($user->role->homeRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home')->with('status', 'You have been signed out.');
    }

    /**
     * A post-login destination is honoured only when it stays on this site.
     *
     * Comparing the string against APP_URL is not enough: "https://example.com"
     * is also a prefix of "https://example.com.attacker.test", so the host is
     * compared on its own. A relative path is accepted, except the protocol
     * relative "//host" form, which a browser treats as another origin.
     */
    private function safeRedirect(string $redirect): ?string
    {
        if ($redirect === '') {
            return null;
        }

        if (str_starts_with($redirect, '//')) {
            return null;
        }

        if (str_starts_with($redirect, '/')) {
            return $redirect;
        }

        $target = parse_url($redirect);
        $app = parse_url((string) config('app.url'));

        if (! is_array($target) || ! is_array($app) || ! isset($target['host'])) {
            return null;
        }

        $sameOrigin = strcasecmp($target['host'], $app['host'] ?? '') === 0
            && strcasecmp($target['scheme'] ?? '', $app['scheme'] ?? '') === 0
            && ($target['port'] ?? null) === ($app['port'] ?? null);

        return $sameOrigin ? $redirect : null;
    }

    /**
     * Workers commonly sign in with a phone number, employers and
     * administrators with an email address. Both are supported.
     *
     * @return array<string,string>
     */
    private function credentialsFor(string $identifier, string $password): array
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $identifier, 'password' => $password];
        }

        $phone = Phone::normalise($identifier);

        if ($phone !== null && User::where('phone', $phone)->exists()) {
            return ['phone' => $phone, 'password' => $password];
        }

        // Fall through to email so the failure message stays identical either
        // way and the form cannot be used to discover which accounts exist.
        return ['email' => $identifier, 'password' => $password];
    }
}
