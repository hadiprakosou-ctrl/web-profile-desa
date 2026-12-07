<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\HistoryMilestone;
use App\Models\MediaAsset;
use App\Models\NewsPost;
use App\Models\PublicDocument;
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

        if ($mimeType === 'image/png') {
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
            || VillageWork::query()->where('before_media_id', $asset->id)->orWhere('after_media_id', $asset->id)->exists()
            || VillageWorkUpdate::query()->where('photo_media_id', $asset->id)->exists();
    }

    public function deleteIfUnreferenced(MediaAsset $asset): bool
    {
        if ($this->isReferenced($asset)) {
            return false;
        }

        Storage::disk($asset->storage_disk)->delete($asset->storage_path);
        $asset->delete();

        return true;
    }
}
