<?php

namespace App\Enums;

enum LetterApplicationStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu Keputusan',
            self::UnderReview => 'Sedang Diproses',
            self::RevisionRequested => 'Perlu Perbaikan',
            self::Approved => 'Disetujui (Siap Diambil)',
            self::ReadyForPickup => 'Disetujui (Siap Diambil)',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::UnderReview => 'warning',
            self::RevisionRequested => 'warning',
            self::Approved => 'success',
            self::ReadyForPickup => 'success',
            self::Completed => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Submitted => 'clock',
            self::UnderReview => 'search',
            self::RevisionRequested => 'file-edit',
            self::Approved => 'check-circle',
            self::ReadyForPickup => 'check-circle',
            self::Completed => 'shield-check',
            self::Rejected => 'x-circle',
            self::Cancelled => 'archive',
        };
    }

    public function canApplicantRevise(): bool
    {
        return $this === self::RevisionRequested;
    }

    public function isFinishedForDelivery(): bool
    {
        return in_array($this, [self::Approved, self::ReadyForPickup, self::Completed], true);
    }
}
