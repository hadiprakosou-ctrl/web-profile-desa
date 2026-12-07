<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\BusinessProfile;
use App\Models\ContactMessage;
use App\Models\DemographicSnapshot;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\ImportBatch;
use App\Models\NewsPost;
use App\Models\PublicDocument;
use App\Models\VillageGreeting;
use App\Models\VillageOfficial;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = [
            'officials' => VillageOfficial::where('is_active', true)->count(),
            'greetings_published' => VillageGreeting::published()->count(),
            'contact_messages_unread' => ContactMessage::where('status', 'unread')->count(),
            'admin_users' => AdminUser::where('is_active', true)->count(),
            'news_published' => NewsPost::where('status', ContentStatus::Published->value)->count(),
            'news_pending' => NewsPost::where('status', ContentStatus::PendingReview->value)->count(),
            'announcements_active' => Announcement::activePublic()->count(),
            'events_upcoming' => Event::published()->where('event_status', 'upcoming')->count(),
            'umkm_published' => BusinessProfile::publishedPublic()->count(),
            'statistics_published' => DemographicSnapshot::published()->count(),
            'gallery_albums' => GalleryAlbum::published()->count(),
            'documents_published' => PublicDocument::publishedPublic()->count(),
        ];

        $latestImportBatch = ImportBatch::query()->latest()->first();

        $recentAuditLogs = AuditLog::with('actor')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('counts', 'latestImportBatch', 'recentAuditLogs'));
    }
}
