<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerVerification extends Model
{
    protected $fillable = ['employer_id', 'reviewer_id', 'decision', 'checklist', 'notes'];

    protected function casts(): array
    {
        return ['checklist' => 'array'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
