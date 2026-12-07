<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Rejected = 'rejected';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingReview => 'Menunggu Review',
            self::Rejected => 'Perlu Revisi',
            self::Published => 'Terbit',
            self::Archived => 'Arsip',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::PendingReview => 'warning',
            self::Rejected => 'danger',
            self::Published => 'success',
            self::Archived => 'info',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'file-edit',
            self::PendingReview => 'clock',
            self::Rejected => 'x-circle',
            self::Published => 'check-circle',
            self::Archived => 'archive',
        };
    }
}
