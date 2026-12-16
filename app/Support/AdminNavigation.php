<?php

namespace App\Support;

use Illuminate\Http\Request;

class AdminNavigation
{
    public const SESSION_KEY = 'admin_last_list_urls';

    /**
     * Simpan URL halaman daftar admin beserta filter query-nya untuk tombol kembali kontekstual.
     */
    public static function rememberIfListRequest(Request $request): void
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || ! $request->hasSession()) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '' || ! str_ends_with($routeName, '.index')) {
            return;
        }

        $path = '/'.ltrim($request->path(), '/');
        $uri = $request->getRequestUri();

        if (! self::isSafeInternalAdminUri($uri, $path)) {
            return;
        }

        $urls = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($urls)) {
            $urls = [];
        }

        $urls[$path] = $uri;
        $request->session()->put(self::SESSION_KEY, $urls);
    }

    /**
     * Kembalikan URL daftar terakhir beserta filter yang tersimpan, atau fallback ke rute standar.
     */
    public static function backUrl(string $fallbackUrl): string
    {
        $path = parse_url($fallbackUrl, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return $fallbackUrl;
        }

        $urls = session()->get(self::SESSION_KEY, []);
        $saved = is_array($urls) ? ($urls[$path] ?? null) : null;

        if (is_string($saved) && self::isSafeInternalAdminUri($saved, $path)) {
            return $saved;
        }

        return $fallbackUrl;
    }

    private static function isSafeInternalAdminUri(string $uri, string $expectedPath): bool
    {
        if ($uri === '' || str_starts_with($uri, '//') || str_contains($uri, '://')) {
            return false;
        }

        $uriPath = parse_url($uri, PHP_URL_PATH);

        return is_string($uriPath) && $uriPath === $expectedPath && str_starts_with($uriPath, '/admin');
    }
}
