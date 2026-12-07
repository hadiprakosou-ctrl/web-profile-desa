<?php

namespace App\Enums;

enum ImportBatchStatus: string
{
    case Uploaded = 'uploaded';
    case Validating = 'validating';
    case Preview = 'preview';
    case Committed = 'committed';
    case RolledBack = 'rolled_back';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Terunggah (Mapping)',
            self::Validating => 'Validasi',
            self::Preview => 'Siap Commit (Preview)',
            self::Committed => 'Berhasil Commit',
            self::RolledBack => 'Di-Rollback',
            self::Failed => 'Gagal',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Uploaded => 'info',
            self::Validating, self::Preview => 'warning',
            self::Committed => 'success',
            self::RolledBack => 'neutral',
            self::Failed, self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Uploaded, self::Validating => 'clock',
            self::Preview => 'eye',
            self::Committed => 'check-circle',
            self::RolledBack => 'archive',
            self::Failed, self::Cancelled => 'x-circle',
        };
    }
}
