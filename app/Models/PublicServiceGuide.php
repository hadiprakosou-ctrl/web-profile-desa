<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\ServiceGuideCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PublicServiceGuide extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'summary',
        'requirements_json',
        'steps_json',
        'estimated_duration',
        'fee_note',
        'service_hours',
        'form_document_id',
        'sort_order',
        'status',
        'published_at',
        'created_by',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceGuideCategory::class,
            'requirements_json' => 'array',
            'steps_json' => 'array',
            'sort_order' => 'integer',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function formDocument(): BelongsTo
    {
        return $this->belongsTo(PublicDocument::class, 'form_document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'panduan-layanan', 180, '');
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
