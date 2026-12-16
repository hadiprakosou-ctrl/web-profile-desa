<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public const CREATED_AT = null;

    private const REQUEST_CACHE_ATTR = '_memo_site_settings_all';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'value_type',
        'is_public',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => self::forgetCache());
        static::deleted(static fn () => self::forgetCache());
    }

    public static function forgetCache(): void
    {
        Cache::forget('site_settings.all');

        if (app()->bound('request')) {
            request()->attributes->remove(self::REQUEST_CACHE_ATTR);
        }
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'updated_by');
    }

    public function typedValue(): mixed
    {
        return match ($this->value_type) {
            'boolean' => filter_var($this->setting_value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->setting_value,
            'json' => json_decode((string) $this->setting_value, true),
            default => $this->setting_value,
        };
    }

    public static function allCached(): array
    {
        if (app()->bound('request') && request()->attributes->has(self::REQUEST_CACHE_ATTR)) {
            /** @var array<string, mixed> $memoized */
            $memoized = request()->attributes->get(self::REQUEST_CACHE_ATTR);

            return $memoized;
        }

        $settings = Cache::rememberForever('site_settings.all', function (): array {
            return self::query()
                ->get()
                ->mapWithKeys(fn (self $setting): array => [$setting->setting_key => $setting->typedValue()])
                ->all();
        });

        if (app()->bound('request')) {
            request()->attributes->set(self::REQUEST_CACHE_ATTR, $settings);
        }

        return $settings;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = self::allCached();

        return $settings[$key] ?? $default;
    }

    public static function isEnabled(string $key, bool $default = false): bool
    {
        return (bool) self::getValue($key, $default);
    }
}
