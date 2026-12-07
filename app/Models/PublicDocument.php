<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PublicDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'media_asset_id',
        'title',
        'slug',
        'document_number',
        'description',
        'document_year',
        'document_date',
        'visibility',
        'is_featured',
        'status',
        'published_at',
        'download_count',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'document_year' => 'integer',
            'document_date' => 'date',
            'is_featured' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'download_count' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function scopePublishedPublic(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value)
            ->where('visibility', 'public');
    }

    public function isDownloadableByPublic(): bool
    {
        return $this->status === ContentStatus::Published
            && $this->visibility === 'public'
            && $this->mediaAsset !== null
            && $this->mediaAsset->storage_disk === 'private';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function fileExtensionLabel(): string
    {
        $mime = $this->mediaAsset?->mime_type ?? '';

        return match ($mime) {
            'application/pdf' => 'PDF',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'XLSX',
            default => strtoupper(pathinfo((string) $this->mediaAsset?->original_name, PATHINFO_EXTENSION) ?: 'DOKUMEN'),
        };
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'dokumen-publik', 200, '');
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
