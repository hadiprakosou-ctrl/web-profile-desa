<?php

$publicPath = realpath(getcwd()) ?: getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

// Serve static assets from public/ (including storage symlink) with efficient caching and gzip headers when running php artisan serve.
if ($uri !== '/' && $uri !== '' && ! str_contains($uri, '..') && ! str_contains($uri, "\0") && preg_match('#(?:^|/)\.[^/]*#', $uri) !== 1) {
    $storagePublicPath = realpath($publicPath.DIRECTORY_SEPARATOR.'storage');
    $candidate = realpath($publicPath.DIRECTORY_SEPARATOR.ltrim(str_replace('/', DIRECTORY_SEPARATOR, $uri), DIRECTORY_SEPARATOR));
    $insidePublic = $candidate !== false && str_starts_with($candidate, $publicPath.DIRECTORY_SEPARATOR);
    $insideStorage = $candidate !== false && $storagePublicPath !== false && str_starts_with($candidate, $storagePublicPath.DIRECTORY_SEPARATOR);

    if (($insidePublic || $insideStorage) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        if ($ext === 'php') {
            require_once $publicPath.'/index.php';

            return true;
        }

        $mimeMap = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'mjs' => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'geojson' => 'application/geo+json; charset=utf-8',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'webp' => 'image/webp',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml; charset=utf-8',
            'ico' => 'image/x-icon',
            'pdf' => 'application/pdf',
        ];

        if (! isset($mimeMap[$ext])) {
            require_once $publicPath.'/index.php';

            return true;
        }

        $mime = $mimeMap[$ext];
        header('Content-Type: '.$mime);
        header('X-Content-Type-Options: nosniff');

        if (str_starts_with($uri, '/build/') || in_array($ext, ['woff2', 'woff'], true)) {
            header('Cache-Control: public, max-age=31536000, immutable');
        } elseif (in_array($ext, ['webp', 'png', 'jpg', 'jpeg', 'svg', 'ico', 'geojson', 'json'], true)) {
            header('Cache-Control: public, max-age=2592000');
        }

        $compressible = in_array($ext, ['css', 'js', 'mjs', 'json', 'geojson', 'svg'], true);
        $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        $body = file_get_contents($candidate);
        if ($body === false) {
            http_response_code(404);

            return true;
        }

        if ($compressible && str_contains($acceptEncoding, 'gzip') && function_exists('gzencode')) {
            $gz = gzencode($body, 6);
            if ($gz !== false) {
                header('Content-Encoding: gzip');
                header('Vary: Accept-Encoding');
                header('Content-Length: '.strlen($gz));
                echo $gz;

                return true;
            }
        }

        header('Content-Length: '.strlen($body));
        echo $body;

        return true;
    }
}

require_once $publicPath.'/index.php';
