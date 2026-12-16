<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\HistoryMilestone;
use App\Models\LetterApplication;
use App\Models\LetterDocument;
use App\Models\MediaAsset;
use App\Models\NewsPost;
use App\Models\PublicDocument;
use App\Models\VillageComplaint;
use App\Models\VillageGreeting;
use App\Models\VillageHistory;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageVideo;
use App\Models\VillageWork;
use App\Models\VillageWorkUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class MediaStorageService
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_ATTACHMENT_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_PRIVATE_DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    private const ALLOWED_LETTER_DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function uploadPublicImage(
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $uploadedBy = null,
    ): MediaAsset {
        return $this->storeToDisk(
            file: $file,
            disk: 'public',
            visibility: 'public',
            directoryPrefix: 'uploads',
            allowedMimes: self::ALLOWED_IMAGE_MIMES,
            errorMessage: 'Format gambar tidak diizinkan. Gunakan JPG, PNG, atau WebP.',
            altText: $altText,
            caption: $caption,
            uploadedBy: $uploadedBy,
        );
    }

    public function uploadPublicAttachment(
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $uploadedBy = null,
    ): MediaAsset {
        return $this->storeToDisk(
            file: $file,
            disk: 'public',
            visibility: 'public',
            directoryPrefix: 'uploads',
            allowedMimes: self::ALLOWED_ATTACHMENT_MIMES,
            errorMessage: 'Format lampiran tidak diizinkan. Gunakan PDF, JPG, PNG, atau WebP.',
            altText: $altText,
            caption: $caption,
            uploadedBy: $uploadedBy,
        );
    }

    /**
     * PRD 6.5 & 10.4: File dokumen publik disimpan permanen pada disk private (luar web root).
     */
    public function uploadPrivateDocument(
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $uploadedBy = null,
    ): MediaAsset {
        return $this->storeToDisk(
            file: $file,
            disk: 'private',
            visibility: 'private',
            directoryPrefix: config('desa.storage.documents_dir', 'documents'),
            allowedMimes: self::ALLOWED_PRIVATE_DOCUMENT_MIMES,
            errorMessage: 'Format dokumen tidak diizinkan. Gunakan PDF, DOCX, atau XLSX.',
            altText: $altText,
            caption: $caption,
            uploadedBy: $uploadedBy,
        );
    }

    /**
     * Dokumen persyaratan pengajuan surat warga (KTP, KK, dsb.) wajib disimpan di disk private terisolasi.
     */
    public function uploadPrivateLetterDocument(
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $uploadedBy = null,
    ): MediaAsset {
        return $this->storeToDisk(
            file: $file,
            disk: 'private',
            visibility: 'private',
            directoryPrefix: config('desa.storage.letter_documents_dir', 'letter-documents'),
            allowedMimes: self::ALLOWED_LETTER_DOCUMENT_MIMES,
            errorMessage: 'Format berkas persyaratan tidak diizinkan. Gunakan PDF, JPG, JPEG, atau PNG.',
            altText: $altText,
            caption: $caption,
            uploadedBy: $uploadedBy,
        );
    }

    /**
     * Lampiran pengaduan warga dan foto tindak lanjut wajib disimpan di disk private terisolasi.
     */
    public function uploadPrivateComplaintAttachment(
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $uploadedBy = null,
    ): MediaAsset {
        return $this->storeToDisk(
            file: $file,
            disk: 'private',
            visibility: 'private',
            directoryPrefix: config('desa.storage.complaint_attachments_dir', 'complaint-attachments'),
            allowedMimes: self::ALLOWED_LETTER_DOCUMENT_MIMES,
            errorMessage: 'Format lampiran tidak diizinkan. Gunakan PDF, JPG, JPEG, atau PNG.',
            altText: $altText,
            caption: $caption,
            uploadedBy: $uploadedBy,
        );
    }

    private function storeToDisk(
        UploadedFile $file,
        string $disk,
        string $visibility,
        string $directoryPrefix,
        array $allowedMimes,
        string $errorMessage,
        ?string $altText,
        ?string $caption,
        ?int $uploadedBy,
    ): MediaAsset {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new InvalidArgumentException('Berkas unggahan tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);

        if (! array_key_exists($detectedMime, $allowedMimes)) {
            throw new InvalidArgumentException($errorMessage);
        }

        $extension = self::ALLOWED_PRIVATE_DOCUMENT_MIMES[$detectedMime]
            ?? self::ALLOWED_ATTACHMENT_MIMES[$detectedMime]
            ?? $allowedMimes[$detectedMime];

        $directory = $directoryPrefix.'/'.now()->format('Y/m');
        $finalMime = $detectedMime;
        $finalSize = (int) $file->getSize();
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = false;

        if ($disk === 'public' && in_array($detectedMime, ['image/jpeg', 'image/png'], true) && $finalSize >= 81920) {
            $optimized = $this->createOptimizedWebpTemp($realPath, $detectedMime);
            if ($optimized !== null) {
                $webpName = Str::uuid()->toString().'.webp';
                $webpPath = $directory.'/'.$webpName;
                $stream = @fopen($optimized['temp_path'], 'rb');
                $putOk = $stream !== false && Storage::disk($disk)->put($webpPath, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                @unlink($optimized['temp_path']);

                if ($putOk) {
                    $storedName = $webpName;
                    $storedPath = $webpPath;
                    $finalMime = 'image/webp';
                    $finalSize = $optimized['size_bytes'];
                }
            }
        }

        if ($storedPath === false) {
            $storedPath = $file->storeAs($directory, $storedName, $disk);
        }

        if ($storedPath === false) {
            throw new RuntimeException("Gagal menyimpan berkas media ke penyimpanan {$disk}.");
        }

        if ($disk === 'public' && in_array($finalMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $this->ensureResponsiveVariants($storedPath, $finalMime);
        }

        return MediaAsset::create([
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_name' => $storedName,
            'storage_disk' => $disk,
            'storage_path' => $storedPath,
            'mime_type' => $finalMime,
            'size_bytes' => $finalSize,
            'visibility' => $visibility,
            'alt_text' => $altText ? mb_substr(trim($altText), 0, 255) : null,
            'caption' => $caption ? mb_substr(trim($caption), 0, 255) : null,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * Kompresi & konversi gambar ke WebP (maks lebar 1600px) hanya bila hasil lebih ringan.
     *
     * @return array{temp_path: string, size_bytes: int}|null
     */
    public function createOptimizedWebpTemp(
        string $sourcePath,
        string $mimeType,
        int $maxWidth = 1600,
        int $quality = 82,
    ): ?array {
        if (! function_exists('imagewebp') || ! is_file($sourcePath)) {
            return null;
        }

        $dimensions = @getimagesize($sourcePath);
        if (! is_array($dimensions) || ($dimensions[0] ?? 0) <= 0 || ($dimensions[1] ?? 0) <= 0) {
            return null;
        }

        $origWidth = (int) $dimensions[0];
        $origHeight = (int) $dimensions[1];
        $origSize = (int) (@filesize($sourcePath) ?: 0);

        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if ($image === false) {
            return null;
        }

        if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
            if (function_exists('imagepalettetotruecolor')) {
                @imagepalettetotruecolor($image);
            }
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }

        $targetImage = $image;
        if ($origWidth > $maxWidth) {
            $newHeight = max(1, (int) round(($origHeight / $origWidth) * $maxWidth));
            $resized = imagecreatetruecolor($maxWidth, $newHeight);
            if ($resized !== false) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                if ($transparent !== false) {
                    imagefilledrectangle($resized, 0, 0, $maxWidth, $newHeight, $transparent);
                }
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($image);
                $targetImage = $resized;
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'webp_');
        if ($tempPath === false) {
            imagedestroy($targetImage);

            return null;
        }

        $written = @imagewebp($targetImage, $tempPath, $quality);
        imagedestroy($targetImage);

        if (! $written || ! is_file($tempPath)) {
            @unlink($tempPath);

            return null;
        }

        $newSize = (int) (@filesize($tempPath) ?: 0);
        if ($newSize <= 0 || ($origSize > 0 && $newSize >= $origSize && $origWidth <= $maxWidth)) {
            @unlink($tempPath);

            return null;
        }

        return [
            'temp_path' => $tempPath,
            'size_bytes' => $newSize,
        ];
    }

    /**
     * Buat varian WebP responsif untuk ukuran kartu dan thumbnail agar payload halaman tetap ringan.
     *
     * @param  array<int, int>  $widths
     */
    public function ensureResponsiveVariants(
        string $relativePath,
        string $mimeType,
        array $widths = [96, 240, 320, 480, 640],
        int $quality = 75,
        bool $overwrite = false,
    ): int {
        if (! function_exists('imagewebp') || ! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 0;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($relativePath)) {
            return 0;
        }

        $absolutePath = $disk->path($relativePath);
        $dims = @getimagesize($absolutePath);
        if (! is_array($dims) || ($dims[0] ?? 0) <= 0) {
            return 0;
        }

        $origWidth = (int) $dims[0];
        $created = 0;

        foreach ($widths as $width) {
            $width = (int) $width;
            if ($width <= 0 || $origWidth <= $width) {
                continue;
            }
            // Hindari membuat varian ikon 96w untuk foto besar agar jumlah file tetap hemat
            if ($width < 120 && $origWidth > 256) {
                continue;
            }

            $variantPath = MediaAsset::variantRelativePath($relativePath, $width);
            if (! $overwrite && $disk->exists($variantPath)) {
                continue;
            }

            $variantQuality = $width <= 320 ? min($quality, 58) : min($quality, 70);
            $optimized = $this->createOptimizedWebpTemp($absolutePath, $mimeType, $width, $variantQuality);
            if ($optimized === null) {
                continue;
            }

            $stream = @fopen($optimized['temp_path'], 'rb');
            $written = $stream !== false && $disk->put($variantPath, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($optimized['temp_path']);

            if ($written) {
                $created++;
            }
        }

        return $created;
    }

    public function isReferenced(MediaAsset $asset): bool
    {
        return VillageProfile::query()
            ->where('logo_media_id', $asset->id)
            ->orWhere('hero_media_id', $asset->id)
            ->exists()
            || VillageGreeting::query()->where('photo_media_id', $asset->id)->exists()
            || VillageHistory::query()->where('cover_media_id', $asset->id)->exists()
            || HistoryMilestone::query()->where('media_asset_id', $asset->id)->exists()
            || VillageOfficial::query()->where('photo_media_id', $asset->id)->exists()
            || NewsPost::withTrashed()->where('thumbnail_media_id', $asset->id)->exists()
            || Announcement::withTrashed()->where('attachment_media_id', $asset->id)->exists()
            || Event::withTrashed()->where('cover_media_id', $asset->id)->exists()
            || VillagePotential::withTrashed()->where('cover_media_id', $asset->id)->exists()
            || BusinessProfile::withTrashed()->where('cover_media_id', $asset->id)->exists()
            || BusinessProduct::withTrashed()->where('media_asset_id', $asset->id)->exists()
            || GalleryAlbum::withTrashed()->where('cover_media_id', $asset->id)->exists()
            || GalleryItem::query()->where('media_asset_id', $asset->id)->exists()
            || VillageVideo::withTrashed()->where('thumbnail_media_id', $asset->id)->exists()
            || PublicDocument::withTrashed()->where('media_asset_id', $asset->id)->exists()
            || LetterDocument::query()->where('media_asset_id', $asset->id)->exists()
            || LetterApplication::withTrashed()->where('signed_document_media_id', $asset->id)->exists()
            || VillageComplaint::withTrashed()
                ->where('attachment_media_id', $asset->id)
                ->orWhere('resolution_media_id', $asset->id)
                ->exists()
            || VillageWork::query()->where('before_media_id', $asset->id)->orWhere('after_media_id', $asset->id)->exists()
            || VillageWorkUpdate::query()->where('photo_media_id', $asset->id)->exists();
    }

    public function deleteIfUnreferenced(MediaAsset $asset): bool
    {
        if ($this->isReferenced($asset)) {
            return false;
        }

        $disk = Storage::disk($asset->storage_disk);
        $disk->delete($asset->storage_path);
        if ($asset->storage_disk === 'public') {
            foreach ([96, 240, 320, 480, 640] as $width) {
                $disk->delete(MediaAsset::variantRelativePath((string) $asset->storage_path, $width));
            }
        }
        $asset->delete();

        return true;
    }
}
