<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterWorkerRequest;
use App\Models\User;
use App\Models\VerificationCode;
use App\Models\WorkerPreference;
use App\Models\WorkerProfile;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterWorkerController extends Controller
{
    public function __construct(private readonly VerificationCodeService $codes) {}

    public function create(Request $request): View
    {
        return view('auth.register-worker', [
            'shift' => $request->string('shift')->toString(),
        ]);
    }

    public function store(RegisterWorkerRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->string('name')->trim()->toString(),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
                'password' => $request->string('password')->toString(),
                'role' => UserRole::Worker->value,
                'status' => UserStatus::Active->value,
            ]);

            $profile = WorkerProfile::create(['user_id' => $user->id]);
            WorkerPreference::create(['worker_profile_id' => $profile->id]);

            return $user;
        });

        $issued = $this->codes->issue(
            $user->phone,
            VerificationCode::PURPOSE_REGISTRATION,
            $user
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('auth.verify')
            ->with('verification', [
                'destination' => $user->phone,
                'purpose' => VerificationCode::PURPOSE_REGISTRATION,
                'delivered' => $issued['delivered'],
                'channel' => $issued['channel'],
                'debug_code' => $issued['debug_code'],
            ]);
    }
}
