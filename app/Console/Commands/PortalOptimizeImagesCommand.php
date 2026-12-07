<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Models\VillageProfile;
use App\Services\MediaStorageService;
use App\Support\PublicPageCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PortalOptimizeImagesCommand extends Command
{
    protected $signature = 'portal:optimize-images {--min-kb=40 : Ukuran minimal berkas (KB) yang diproses} {--quality=82 : Kualitas WebP (1-100)}';

    protected $description = 'Mengonversi dan mengompresi aset gambar publik berukuran besar ke format WebP secara aman.';

    public function handle(MediaStorageService $mediaService): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('Ekstensi GD WebP tidak aktif pada PHP ini.');

            return self::FAILURE;
        }

        $minBytes = max(1, (int) $this->option('min-kb')) * 1024;
        $quality = min(95, max(50, (int) $this->option('quality')));

        $assets = MediaAsset::query()
            ->where('storage_disk', 'public')
            ->whereIn('mime_type', ['image/jpeg', 'image/png'])
            ->where('size_bytes', '>=', $minBytes)
            ->orderByDesc('size_bytes')
            ->get();

        if ($assets->isEmpty()) {
            $this->info('Tidak ada aset JPEG/PNG melebihi ambang ukuran untuk dioptimalkan.');

            return self::SUCCESS;
        }

        $disk = Storage::disk('public');
        $converted = 0;
        $savedBytes = 0;

        foreach ($assets as $asset) {
            $oldPath = (string) $asset->storage_path;
            if ($oldPath === '' || ! $disk->exists($oldPath)) {
                continue;
            }

            $absolutePath = $disk->path($oldPath);
            $optimized = $mediaService->createOptimizedWebpTemp($absolutePath, (string) $asset->mime_type, 1600, $quality);
            if ($optimized === null) {
                continue;
            }

            $newPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $oldPath) ?: ($oldPath.'.webp');
            $stream = @fopen($optimized['temp_path'], 'rb');
            $written = $stream !== false && $disk->put($newPath, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($optimized['temp_path']);

            if (! $written) {
                continue;
            }

            $beforeSize = (int) $asset->size_bytes;
            $afterSize = (int) $optimized['size_bytes'];

            $asset->update([
                'stored_name' => basename($newPath),
                'storage_path' => $newPath,
                'mime_type' => 'image/webp',
                'size_bytes' => $afterSize,
            ]);

            if ($newPath !== $oldPath) {
                $disk->delete($oldPath);
            }

            $converted++;
            $savedBytes += max(0, $beforeSize - $afterSize);
        }

        VillageProfile::forgetCache();
        PublicPageCache::bumpHome();

        $savedKb = round($savedBytes / 1024, 1);
        $this->info("Optimasi selesai: {$converted} gambar dikonversi ke WebP (hemat {$savedKb} KB).");

        return self::SUCCESS;
    }
}
