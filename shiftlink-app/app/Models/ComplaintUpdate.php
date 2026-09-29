<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintUpdate extends Model
{
    public const KIND_NOTE = 'note';

    public const KIND_STATUS = 'status_change';

    public const KIND_ASSIGNMENT = 'assignment';

    public const KIND_RESOLUTION = 'resolution';

    protected $fillable = ['complaint_id', 'user_id', 'kind', 'body', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
