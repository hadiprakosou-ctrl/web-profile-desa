<?php

namespace App\Enums;

enum LetterDocumentStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Invalid = 'invalid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Valid => 'Sesuai / Sah',
            self::Invalid => 'Perlu Diganti / Tidak Jelas',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Pending => 'neutral',
            self::Valid => 'success',
            self::Invalid => 'danger',
        };
    }
}
