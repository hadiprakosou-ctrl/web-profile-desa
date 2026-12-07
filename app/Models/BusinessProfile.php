<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class BusinessProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'business_code',
        'business_name',
        'slug',
        'description',
        'owner_display_name',
        'administrative_unit_id',
        'public_phone',
        'public_contact_consent',
        'consent_note',
        'cover_media_id',
        'is_featured',
        'is_active',
        'status',
        'published_at',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'public_contact_consent' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function scopePublishedPublic(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->where('is_active', true);
    }

    public function visiblePublicPhone(): ?string
    {
        if (! $this->public_contact_consent || ! $this->public_phone || trim($this->public_phone) === '') {
            return null;
        }

        return $this->public_phone;
    }

    public function whatsappHref(): ?string
    {
        $phone = $this->visiblePublicPhone();
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function administrativeUnit(): BelongsTo
    {
        return $this->belongsTo(AdministrativeUnit::class, 'administrative_unit_id');
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(BusinessProduct::class, 'business_id');
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name) ?: 'umkm', 180, '');
        $slug = $base;
        $counter = 2;

        while (self::withTrashed()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
