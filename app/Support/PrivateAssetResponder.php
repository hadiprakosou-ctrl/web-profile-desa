<?php

namespace App\Support;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateAssetResponder
{
    /**
     * Hanya format gambar raster dan PDF yang boleh ditampilkan inline di browser.
     *
     * @var array<int, string>
     */
    private const INLINE_SAFE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    public static function stream(?MediaAsset $asset, string $filename, bool $inline = false): StreamedResponse
    {
        abort_unless(
            $asset && $asset->storage_disk === 'private' && Storage::disk('private')->exists($asset->storage_path),
            404
        );

        $mime = strtolower((string) $asset->mime_type);
        $headers = [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
        ];

        if ($inline && in_array($mime, self::INLINE_SAFE_MIMES, true)) {
            return Storage::disk('private')->response($asset->storage_path, $filename, $headers);
        }

        return Storage::disk('private')->download($asset->storage_path, $filename, $headers);
    }
}
