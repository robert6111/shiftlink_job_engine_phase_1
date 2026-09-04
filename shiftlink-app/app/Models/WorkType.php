<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The six approved flexible work types. Permanent employment is out of scope
 * and no permanent work type exists or may be created.
 */
class WorkType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function staffingRequests(): HasMany
    {
        return $this->hasMany(StaffingRequest::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
