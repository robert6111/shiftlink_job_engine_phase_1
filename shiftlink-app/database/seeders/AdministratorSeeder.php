<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the first platform administrator. In a non-local environment the
 * password comes from ADMIN_INITIAL_PASSWORD, or a random one is generated and
 * printed once so it is never committed to the repository.
 */
class AdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@shiftlinktz.co.tz');

        if (User::where('email', $email)->exists()) {
            return;
        }

        $local = app()->environment(['local', 'testing', 'development']);
        $password = env('ADMIN_INITIAL_PASSWORD') ?: ($local ? 'password' : Str::password(16));

        User::create([
            'name' => env('ADMIN_NAME', 'Joseph Mtei'),
            'email' => $email,
            'phone' => env('ADMIN_PHONE', '+255700000001'),
            'password' => Hash::make($password),
            'role' => UserRole::Admin->value,
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        if (! $local && ! env('ADMIN_INITIAL_PASSWORD')) {
            $this->command?->warn("Administrator created: {$email}");
            $this->command?->warn("Initial password (shown once): {$password}");
        }
    }
}
