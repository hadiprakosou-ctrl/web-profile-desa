<?php

namespace App\Services;

use Mews\Purifier\Facades\Purifier;

class HtmlSanitizerService
{
    /**
     * Sanitasi HTML pada saat penyimpanan (sanitize-on-write) menggunakan whitelist HTMLPurifier.
     */
    public function clean(?string $html, string $profile = 'editorial'): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return (string) Purifier::clean($html, $profile);
    }
}
