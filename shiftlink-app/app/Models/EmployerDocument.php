<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Private company documents reviewed during employer approval. Stored on the
 * private disk and never exposed to workers.
 */
class EmployerDocument extends Model
{
    public const TYPES = [
        'business_registration' => 'Business registration certificate',
        'tin_certificate' => 'TIN certificate',
        'contact_person_id' => 'Contact person identity document',
        'other' => 'Other supporting document',
    ];

    protected $fillable = [
        'employer_id', 'uploaded_by', 'type', 'title', 'file_path',
        'original_name', 'mime_type', 'size_bytes', 'status',
    ];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return ['status' => DocumentStatus::class, 'reviewed_at' => 'datetime'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? 'Document';
    }

    public function sizeForHumans(): string
    {
        $kb = $this->size_bytes / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1).' MB' : number_format($kb, 0).' KB';
    }
}
