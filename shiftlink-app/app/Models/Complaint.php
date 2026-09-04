<?php

namespace App\Models;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    protected $fillable = [
        'reference', 'complainant_id', 'respondent_id', 'booking_id',
        'staffing_request_id', 'category', 'subject', 'description', 'priority',
        'status', 'assigned_to', 'resolution_outcome', 'resolution',
        'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ComplaintCategory::class,
            'priority' => ComplaintPriority::class,
            'status' => ComplaintStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function complainant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'complainant_id');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->oldest();
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
