<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Batasi panjang kata kunci pencarian dan hapus wildcard LIKE agar query tetap aman dan terkontrol.
     *
     * @return array{0: string, 1: string}
     */
    protected function normalizeSearchQuery(Request $request, string $key = 'q', int $maxLength = 100): array
    {
        $raw = mb_substr(trim((string) $request->query($key, '')), 0, $maxLength);
        $sanitized = trim(str_replace(['%', '_', '\\'], '', $raw));

        return [$raw, $sanitized];
    }
}
