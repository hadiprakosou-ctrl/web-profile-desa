<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    protected $fillable = [
        'original_name',
        'stored_name',
        'storage_disk',
        'storage_path',
        'mime_type',
        'size_bytes',
        'visibility',
        'alt_text',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'uploaded_by');
    }

    public function publicUrl(): ?string
    {
        if ($this->storage_disk !== 'public' || $this->visibility !== 'public') {
            return null;
        }

        if (config('filesystems.disks.public.driver') === 'local') {
            return '/storage/'.ltrim((string) $this->storage_path, '/');
        }

        return Storage::disk('public')->url($this->storage_path);
    }

    public static function variantRelativePath(string $storagePath, int $width): string
    {
        $normalized = ltrim(str_replace('\\', '/', $storagePath), '/');
        $dir = trim(dirname($normalized), './');
        $stem = pathinfo($normalized, PATHINFO_FILENAME);

        return ($dir !== '' ? $dir.'/' : '').'variants/'.$width.'w/'.$stem.'.webp';
    }

    public function variantUrl(int $width): ?string
    {
        if ($this->storage_disk !== 'public' || $this->visibility !== 'public' || ! str_starts_with((string) $this->mime_type, 'image/')) {
            return null;
        }

        $variantPath = self::variantRelativePath((string) $this->storage_path, $width);
        $disk = Storage::disk('public');

        if (config('filesystems.disks.public.driver') === 'local') {
            if (! is_file($disk->path($variantPath))) {
                return null;
            }

            return '/storage/'.$variantPath;
        }

        return $disk->exists($variantPath) ? $disk->url($variantPath) : null;
    }

    /**
     * @param  array<int, int>  $widths
     */
    public function srcset(array $widths = [240, 320, 480, 640], int $defaultFallbackWidth = 720): ?string
    {
        $baseUrl = $this->publicUrl();
        if ($baseUrl === null) {
            return null;
        }

        $entries = [];
        $maxVariantWidth = 0;

        foreach ($widths as $width) {
            $url = $this->variantUrl((int) $width);
            if ($url !== null) {
                $entries[] = $url.' '.((int) $width).'w';
                $maxVariantWidth = max($maxVariantWidth, (int) $width);
            }
        }

        if ($entries === []) {
            return null;
        }

        $fallbackWidth = $defaultFallbackWidth;
        if (config('filesystems.disks.public.driver') === 'local') {
            $origPath = Storage::disk('public')->path((string) $this->storage_path);
            if (is_file($origPath)) {
                $dims = @getimagesize($origPath);
                if (is_array($dims) && ($dims[0] ?? 0) > 0) {
                    $fallbackWidth = (int) $dims[0];
                }
            }
        }

        if ($fallbackWidth > $maxVariantWidth) {
            $entries[] = $baseUrl.' '.$fallbackWidth.'w';
        }

        return implode(', ', $entries);
    }

    public function humanSize(): string
    {
        $bytes = $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
