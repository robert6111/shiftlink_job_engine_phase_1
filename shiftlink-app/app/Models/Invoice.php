<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A cost record grouping for the employer Cost and Invoice Tracking screen.
 * Phase 1 does not process payments; status reflects what the platform has
 * been told, not a gateway result.
 */
class Invoice extends Model
{
    protected $fillable = [
        'reference', 'employer_id', 'period_start', 'period_end', 'total_amount',
        'status', 'issued_at', 'due_on', 'settled_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'due_on' => 'date',
            'issued_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function costRecords(): HasMany
    {
        return $this->hasMany(EmployerCostRecord::class);
    }

    public function totalLabel(): string
    {
        return Money::amount($this->total_amount);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
