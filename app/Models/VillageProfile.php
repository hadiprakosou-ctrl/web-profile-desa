<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class VillageProfile extends Model
{
    public const CREATED_AT = null;

    private const CACHE_KEY = 'village_profile.current_payload';

    private const REQUEST_CACHE_ATTR = '_memo_village_profile_payload';

    protected $table = 'village_profile';

    protected $fillable = [
        'village_name',
        'official_name',
        'subdistrict_name',
        'regency_name',
        'province_name',
        'address',
        'postal_code',
        'phone',
        'email',
        'whatsapp',
        'operational_hours_json',
        'social_links_json',
        'latitude',
        'longitude',
        'area_km2',
        'logo_media_id',
        'hero_media_id',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'operational_hours_json' => 'array',
            'social_links_json' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'area_km2' => 'float',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => self::forgetCache());
    }

    public static function forgetCache(): void
    {
        Cache::forget('village_profile.current');
        Cache::forget(self::CACHE_KEY);

        if (app()->bound('request')) {
            request()->attributes->remove(self::REQUEST_CACHE_ATTR);
        }
    }

    public function logoMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'logo_media_id');
    }

    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'hero_media_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'updated_by');
    }

    public static function current(): ?self
    {
        $payload = null;
        if (app()->bound('request') && request()->attributes->has(self::REQUEST_CACHE_ATTR)) {
            $payload = request()->attributes->get(self::REQUEST_CACHE_ATTR);
        } else {
            // Simpan sebagai array primitif agar aman terhadap Laravel 13 serializable_classes => false
            $payload = Cache::rememberForever(self::CACHE_KEY, function (): ?array {
                $profile = self::query()->with(['logoMedia', 'heroMedia'])->first();
                if (! $profile) {
                    return null;
                }

                return [
                    'attributes' => $profile->getAttributes(),
                    'logo' => $profile->logoMedia?->getAttributes(),
                    'hero' => $profile->heroMedia?->getAttributes(),
                ];
            });

            if (app()->bound('request')) {
                request()->attributes->set(self::REQUEST_CACHE_ATTR, $payload);
            }
        }

        if (! is_array($payload) || empty($payload['attributes'])) {
            return null;
        }

        $instance = (new self)->newFromBuilder($payload['attributes']);
        $instance->setRelation(
            'logoMedia',
            ! empty($payload['logo']) ? (new MediaAsset)->newFromBuilder($payload['logo']) : null
        );
        $instance->setRelation(
            'heroMedia',
            ! empty($payload['hero']) ? (new MediaAsset)->newFromBuilder($payload['hero']) : null
        );

        return $instance;
    }
}
