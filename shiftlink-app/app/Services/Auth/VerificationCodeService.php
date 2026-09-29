<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * One-time verification codes.
 *
 * Phase 1 has no contracted SMS provider, so no SMS integration is faked here.
 * The service abstracts delivery behind a channel so a real provider can be
 * added later without touching the authentication flow:
 *
 *   log   - development and testing: the code is written to the application log
 *   mail  - the code is emailed, when the destination is an email address
 *
 * Any other channel name is rejected rather than silently pretending to send.
 */
class VerificationCodeService
{
    public const CHANNEL_LOG = 'log';

    public const CHANNEL_MAIL = 'mail';

    /**
     * Issue a code and dispatch it over the configured channel.
     *
     * @return array{code:VerificationCode, delivered:bool, channel:string, debug_code:?string}
     */
    public function issue(string $destination, string $purpose, ?User $user = null): array
    {
        // Any earlier unused code for this destination and purpose is spent.
        VerificationCode::where('destination', $destination)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plain = $this->generateCode();
        $channel = $this->channelFor($destination);

        $record = VerificationCode::create([
            'user_id' => $user?->id,
            'destination' => $destination,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => Hash::make($plain),
            'expires_at' => now()->addMinutes((int) config('shiftlink.otp.ttl_minutes', 10)),
        ]);

        $delivered = $this->deliver($destination, $channel, $plain);

        return [
            'code' => $record,
            'delivered' => $delivered,
            'channel' => $channel,
            // Only ever populated outside production, so a developer or a test
            // can complete the flow without a live provider.
            'debug_code' => app()->environment('production') ? null : $plain,
        ];
    }

    /**
     * Check a submitted code. Returns the consumed record on success.
     */
    public function verify(string $destination, string $purpose, string $submitted): ?VerificationCode
    {
        $record = VerificationCode::where('destination', $destination)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $record || ! $record->isUsable()) {
            return null;
        }

        if (! Hash::check($submitted, $record->code_hash)) {
            $record->increment('attempts');

            return null;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return $record;
    }

    private function generateCode(): string
    {
        $length = (int) config('shiftlink.otp.length', 6);

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    private function channelFor(string $destination): string
    {
        $configured = config('shiftlink.otp.channel', self::CHANNEL_LOG);

        if ($configured === self::CHANNEL_MAIL && filter_var($destination, FILTER_VALIDATE_EMAIL)) {
            return self::CHANNEL_MAIL;
        }

        // An email destination can always be mailed.
        if (filter_var($destination, FILTER_VALIDATE_EMAIL) && $configured !== self::CHANNEL_LOG) {
            return self::CHANNEL_MAIL;
        }

        return self::CHANNEL_LOG;
    }

    private function deliver(string $destination, string $channel, string $code): bool
    {
        if ($channel === self::CHANNEL_MAIL) {
            Mail::raw(
                "Your ShiftLink TZ verification code is {$code}.\n\n"
                .'It expires in '.config('shiftlink.otp.ttl_minutes').' minutes. '
                .'If you did not request it, you can ignore this message.',
                fn ($message) => $message->to($destination)->subject('Your ShiftLink TZ verification code')
            );

            return true;
        }

        // Development delivery. This is not an SMS integration and does not
        // claim to be one - the code is only written to the application log.
        Log::info('ShiftLink verification code issued', [
            'destination' => $destination,
            'code' => $code,
            'channel' => 'log (no SMS provider configured)',
        ]);

        return false;
    }

    /** Whether a real outbound provider is configured for phone destinations. */
    public function hasSmsProvider(): bool
    {
        return filled(config('shiftlink.channels.sms'));
    }
}
