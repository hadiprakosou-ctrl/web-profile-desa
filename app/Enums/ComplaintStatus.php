<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Submitted = 'submitted';
    case Verified = 'verified';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diterima',
            self::Verified => 'Diverifikasi',
            self::InProgress => 'Ditindaklanjuti',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak / Tidak Valid',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Verified => 'neutral',
            self::InProgress => 'warning',
            self::Resolved => 'success',
            self::Rejected => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Submitted => 'clock',
            self::Verified => 'shield-check',
            self::InProgress => 'message-square',
            self::Resolved => 'check-circle',
            self::Rejected => 'x-circle',
        };
    }
}
