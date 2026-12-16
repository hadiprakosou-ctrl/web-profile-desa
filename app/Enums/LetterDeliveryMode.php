<?php

namespace App\Enums;

enum LetterDeliveryMode: string
{
    case OfficePickup = 'office_pickup';
    case DigitalDownload = 'digital_download';

    public function label(): string
    {
        return match ($this) {
            self::OfficePickup => 'Ambil di Kantor Desa',
            self::DigitalDownload => 'Unduh Dokumen Digital (TTE)',
        };
    }
}
