<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Worker documents live on the private disk under randomised paths and are
 * only ever streamed through an authorised controller. Employers never see the
 * file or the reference number, only the verification status.
 */
class WorkerDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_profile_id', 'type', 'title', 'file_path', 'original_name',
        'mime_type', 'size_bytes', 'reference_number', 'status', 'expires_on',
    ];

    protected $hidden = ['file_path', 'reference_number'];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'expires_on' => 'date',
            'reviewed_at' => 'datetime',
            'reference_number' => 'encrypted',
        ];
    }

    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->isPast();
    }

    /** Masked form of an identity number, safe for admin display. */
    protected function maskedReference(): Attribute
    {
        return Attribute::get(function (): ?string {
            $value = $this->reference_number;

            if (! $value) {
                return null;
            }

            return str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
        });
    }

    public function displayName(): string
    {
        return $this->title ?: $this->type->label();
    }

    public function sizeForHumans(): string
    {
        $kb = $this->size_bytes / 1024;

        return $kb >= 1024
            ? number_format($kb / 1024, 1).' MB'
            : number_format($kb, 0).' KB';
    }
}
