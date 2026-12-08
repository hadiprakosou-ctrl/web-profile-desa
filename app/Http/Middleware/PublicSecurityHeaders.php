<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class PublicSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $isHttpsOrProd = config('app.env') === 'production' || $request->isSecure();

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce, $isHttpsOrProd));

        if (config('app.env') === 'production' && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        if (! config('desa.seo.allow_indexing')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->compressTextResponseIfSupported($request, $response);

        return $response;
    }

    private function compressTextResponseIfSupported(Request $request, Response $response): void
    {
        if (app()->runningUnitTests() || ! function_exists('gzencode')) {
            return;
        }

        if ($response->headers->has('Content-Encoding')) {
            return;
        }

        $acceptEncoding = (string) $request->headers->get('Accept-Encoding', '');
        if (! str_contains($acceptEncoding, 'gzip')) {
            return;
        }

        $contentType = (string) $response->headers->get('Content-Type', 'text/html');
        if (! str_contains($contentType, 'text/') && ! str_contains($contentType, 'application/xml') && ! str_contains($contentType, 'application/json')) {
            return;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < 1024) {
            return;
        }

        $compressed = gzencode($content, 6);
        if ($compressed === false) {
            return;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Vary', 'Accept-Encoding');
        $response->headers->set('Content-Length', (string) strlen($compressed));
    }

    private function contentSecurityPolicy(string $nonce, bool $upgradeInsecure): string
    {
        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data: https://*.tile.openstreetmap.org https://server.arcgisonline.com https://unpkg.com https://i.ytimg.com",
            "font-src 'self' data:",
            "style-src 'self' 'unsafe-inline' https://unpkg.com",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' https://challenges.cloudflare.com https://unpkg.com",
            "connect-src 'self' https://challenges.cloudflare.com",
            'frame-src https://challenges.cloudflare.com https://www.youtube-nocookie.com https://www.youtube.com https://www.openstreetmap.org https://www.openstreetmap.fr https://www.openstreetmap.de',
        ];

        if ($upgradeInsecure) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
