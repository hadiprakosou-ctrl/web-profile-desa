<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\AdminUser;

class ContentWorkflowService
{
    public function resolveTargetStatus(
        string $requestedAction,
        AdminUser $actor,
        string $publishPermission,
    ): ContentStatus {
        return match ($requestedAction) {
            'publish' => $actor->can($publishPermission)
                ? ContentStatus::Published
                : ContentStatus::PendingReview,
            'pending_review' => ContentStatus::PendingReview,
            'rejected' => $actor->can($publishPermission)
                ? ContentStatus::Rejected
                : ContentStatus::PendingReview,
            'archived' => $actor->can($publishPermission)
                ? ContentStatus::Archived
                : ContentStatus::Draft,
            default => ContentStatus::Draft,
        };
    }

    public function resolveReviewAction(
        string $decision,
        AdminUser $actor,
        string $reviewPermission,
        string $publishPermission,
    ): ContentStatus {
        if ($decision === 'approve' && $actor->can($publishPermission)) {
            return ContentStatus::Published;
        }

        if ($decision === 'reject' && ($actor->can($reviewPermission) || $actor->can($publishPermission))) {
            return ContentStatus::Rejected;
        }

        if ($decision === 'archive' && $actor->can($publishPermission)) {
            return ContentStatus::Archived;
        }

        return ContentStatus::PendingReview;
    }
}
