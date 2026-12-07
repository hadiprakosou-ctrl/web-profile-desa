<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class VillageVideo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'provider',
        'external_url',
        'embed_id',
        'thumbnail_media_id',
        'duration_seconds',
        'is_featured',
        'status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_featured' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published->value);
    }

    public function thumbnailMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'thumbnail_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }

    public function embedUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.rawurlencode($this->embed_id).'?rel=0';
    }

    public function thumbnailUrl(): string
    {
        return $this->thumbnailMedia?->publicUrl()
            ?? 'https://i.ytimg.com/vi/'.rawurlencode($this->embed_id).'/hqdefault.jpg';
    }

    public function formattedDuration(): ?string
    {
        if (! $this->duration_seconds) {
            return null;
        }

        $minutes = intdiv($this->duration_seconds, 60);
        $seconds = $this->duration_seconds % 60;

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    public static function extractYoutubeId(string $url): ?string
    {
        $parsed = parse_url(trim($url));
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        $host = strtolower($parsed['host']);
        $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'];
        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        if ($host === 'youtu.be') {
            $id = trim((string) ($parsed['path'] ?? ''), '/');

            return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) === 1 ? $id : null;
        }

        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (! empty($query['v']) && preg_match('/^[a-zA-Z0-9_-]{11}$/', (string) $query['v']) === 1) {
                return (string) $query['v'];
            }
        }

        $path = (string) ($parsed['path'] ?? '');
        if (preg_match('#^/(?:embed|shorts|live)/([a-zA-Z0-9_-]{11})#', $path, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'video', 200, '');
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
