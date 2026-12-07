<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveAnnouncementRequest;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $validStatuses = array_map(fn (ContentStatus $s) => $s->value, ContentStatus::cases());

        $announcements = Announcement::query()
            ->with(['creator', 'reviewer', 'attachmentMedia'])
            ->when(in_array($status, $validStatuses, true), fn ($q) => $q->where('status', $status))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.pengumuman.index', compact('announcements', 'status'));
    }

    public function create(): View
    {
        $announcement = new Announcement(['status' => ContentStatus::Draft]);

        return view('admin.pengumuman.form', compact('announcement'));
    }

    public function store(SaveAnnouncementRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'announcements.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : Announcement::generateUniqueSlug($request->validated('title'));

        $announcement = DB::transaction(function () use ($request, $actor, $targetStatus, $slug): Announcement {
            $attachmentId = null;
            if ($request->hasFile('attachment')) {
                $attachmentId = $this->mediaStorage->uploadPublicAttachment(
                    file: $request->file('attachment'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return Announcement::query()->create([
                'title' => $request->validated('title'),
                'slug' => $slug,
                'content' => $this->sanitizer->clean($request->validated('content')),
                'priority' => $request->validated('priority'),
                'attachment_media_id' => $attachmentId,
                'starts_at' => $request->validated('starts_at'),
                'ends_at' => $request->validated('ends_at'),
                'status' => $targetStatus->value,
                'created_by' => $actor->id,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'announcements',
            entityId: $announcement->id,
            summary: "Membuat pengumuman: {$announcement->title} ({$targetStatus->label()})",
            newValues: ['status' => $announcement->status->value, 'priority' => $announcement->priority->value],
        );

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil disimpan.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.pengumuman.form', compact('announcement'));
    }

    public function update(SaveAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $announcement->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'announcements.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : Announcement::generateUniqueSlug($request->validated('title'), $announcement->id);

        DB::transaction(function () use ($request, $announcement, $actor, $targetStatus, $slug): void {
            $data = [
                'title' => $request->validated('title'),
                'slug' => $slug,
                'content' => $this->sanitizer->clean($request->validated('content')),
                'priority' => $request->validated('priority'),
                'starts_at' => $request->validated('starts_at'),
                'ends_at' => $request->validated('ends_at'),
                'status' => $targetStatus->value,
                'rejection_note' => $targetStatus === ContentStatus::Rejected ? $announcement->rejection_note : null,
            ];

            if ($targetStatus === ContentStatus::Published) {
                $data['reviewed_by'] = $actor->id;
                $data['reviewed_at'] = now();
            }

            if ($request->hasFile('attachment')) {
                $data['attachment_media_id'] = $this->mediaStorage->uploadPublicAttachment(
                    file: $request->file('attachment'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $announcement->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'announcements',
            entityId: $announcement->id,
            summary: "Memperbarui pengumuman: {$announcement->title}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $targetStatus->value],
        );

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, Announcement $announcement): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $announcement->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'announcements.manage',
            'announcements.publish'
        );

        $announcement->update([
            'status' => $nextStatus->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'announcements',
            entityId: $announcement->id,
            summary: "Review pengumuman ({$nextStatus->label()}): {$announcement->title}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus->value, 'rejection_note' => $announcement->rejection_note],
        );

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', "Status pengumuman diperbarui menjadi {$nextStatus->label()}.");
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $id = $announcement->id;
        $announcement->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'announcements',
            entityId: $id,
            summary: "Menghapus pengumuman: {$title}",
        );

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}
