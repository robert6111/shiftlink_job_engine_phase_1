<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationCode extends Model
{
    use MassPrunable;

    public const PURPOSE_REGISTRATION = 'registration';

    public const PURPOSE_LOGIN = 'login';

    protected $fillable = [
        'user_id', 'destination', 'channel', 'purpose', 'code_hash',
        'attempts', 'expires_at', 'consumed_at',
    ];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];
    }

    /** A code that is spent or long expired has no further use. */
    public function prunable(): Builder
    {
        return static::where(
            'created_at',
            '<',
            now()->subDays((int) config('shiftlink.retention.verification_code_days', 30)),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null
            && $this->expires_at->isFuture()
            && $this->attempts < (int) config('shiftlink.otp.max_attempts', 5);
    }
}
