<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\PpidClassification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PpidInformationItem extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'classification',
        'responsible_unit',
        'summary',
        'document_id',
        'external_url',
        'published_year',
        'status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'classification' => PpidClassification::class,
            'published_year' => 'integer',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PublicDocument::class, 'document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'informasi-ppid', 180, '');
        $slug = $base;
        $counter = 2;

        while (self::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
