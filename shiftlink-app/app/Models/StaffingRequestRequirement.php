<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffingRequestRequirement extends Model
{
    public const KIND_DOCUMENT = 'document';

    public const KIND_OTHER = 'other';

    protected $fillable = [
        'staffing_request_id', 'kind', 'document_type', 'description', 'is_mandatory',
    ];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean'];
    }

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function documentType(): ?DocumentType
    {
        return $this->document_type ? DocumentType::tryFrom($this->document_type) : null;
    }
}
