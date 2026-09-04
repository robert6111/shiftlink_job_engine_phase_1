<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Configurable application settings. Secrets, credentials and environment
 * values are never stored or exposed here.
 */
class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'label', 'description', 'is_editable'];

    protected function casts(): array
    {
        return ['is_editable' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('shiftlink.settings'));
        static::deleted(fn () => Cache::forget('shiftlink.settings'));
    }

    public static function all_cached(): array
    {
        return Cache::rememberForever('shiftlink.settings', fn () => static::query()
            ->pluck('value', 'key')
            ->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all_cached()[$key] ?? $default;
    }

    public static function boolean(string $key, bool $default = false): bool
    {
        $value = static::get($key);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            default => $this->value,
        };
    }
}
