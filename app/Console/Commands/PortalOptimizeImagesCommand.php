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
    protected $signature = 'portal:optimize-images {--min-kb=40 : Ukuran minimal berkas (KB) yang diproses} {--quality=82 : Kualitas WebP (1-100)} {--recompress-webp : Kompresi ulang aset WebP yang sudah ada bila ukurannya bisa diperkecil}';

    protected $description = 'Mengonversi dan mengompresi aset gambar publik ke format WebP beserta varian ukuran responsif.';

    public function handle(MediaStorageService $mediaService): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('Ekstensi GD WebP tidak aktif pada PHP ini.');

            return self::FAILURE;
        }

        $minBytes = max(1, (int) $this->option('min-kb')) * 1024;
        $quality = min(95, max(50, (int) $this->option('quality')));
        $recompressWebp = (bool) $this->option('recompress-webp');

        $targetMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $assets = MediaAsset::query()
            ->where('storage_disk', 'public')
            ->whereIn('mime_type', $targetMimes)
            ->orderByDesc('size_bytes')
            ->get();

        if ($assets->isEmpty()) {
            $this->info('Tidak ada aset gambar publik untuk dioptimalkan.');

            return self::SUCCESS;
        }

        $disk = Storage::disk('public');
        $converted = 0;
        $variantsCreated = 0;
        $savedBytes = 0;

        foreach ($assets as $asset) {
            $oldPath = (string) $asset->storage_path;
            if ($oldPath === '' || ! $disk->exists($oldPath)) {
                continue;
            }

            $mime = (string) $asset->mime_type;
            $shouldConvert = ($mime !== 'image/webp' && (int) $asset->size_bytes >= $minBytes)
                || ($recompressWebp && $mime === 'image/webp' && (int) $asset->size_bytes >= $minBytes);

            if ($shouldConvert) {
                $absolutePath = $disk->path($oldPath);
                $optimized = $mediaService->createOptimizedWebpTemp($absolutePath, $mime, 1600, $quality);
                if ($optimized !== null) {
                    $newPath = preg_replace('/\.(jpe?g|png|webp)$/i', '.webp', $oldPath) ?: ($oldPath.'.webp');
                    $stream = @fopen($optimized['temp_path'], 'rb');
                    $written = $stream !== false && $disk->put($newPath, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    @unlink($optimized['temp_path']);

                    if ($written) {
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
                        $oldPath = $newPath;
                        $mime = 'image/webp';
                    }
                }
            }

            $variantsCreated += $mediaService->ensureResponsiveVariants($oldPath, $mime, quality: min($quality, 75), overwrite: $recompressWebp);
        }

        VillageProfile::forgetCache();
        PublicPageCache::bumpHome();

        $savedKb = round($savedBytes / 1024, 1);
        $this->info("Optimasi selesai: {$converted} gambar dioptimalkan (hemat {$savedKb} KB), {$variantsCreated} varian responsif dibuat.");

        return self::SUCCESS;
    }
}
