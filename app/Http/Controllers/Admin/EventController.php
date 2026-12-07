<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveEventRequest;
use App\Models\AdminUser;
use App\Models\Event;
use App\Models\NewsPost;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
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

        $events = Event::query()
            ->with(['relatedNews', 'coverMedia', 'creator'])
            ->when(in_array($status, ['draft', 'published', 'archived'], true), fn ($q) => $q->where('publish_status', $status))
            ->orderByDesc('starts_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.agenda.index', compact('events', 'status'));
    }

    public function create(): View
    {
        $event = new Event([
            'publish_status' => ContentStatus::Draft,
        ]);
        $newsOptions = NewsPost::published()->latest('published_at')->limit(30)->get(['id', 'title']);

        return view('admin.agenda.form', compact('event', 'newsOptions'));
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetPublishStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'events.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : Event::generateUniqueSlug($request->validated('title'));

        $event = DB::transaction(function () use ($request, $actor, $targetPublishStatus, $slug): Event {
            $coverId = null;
            if ($request->hasFile('cover')) {
                $coverId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return Event::query()->create([
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $this->sanitizer->clean($request->validated('description')),
                'starts_at' => $request->validated('starts_at'),
                'ends_at' => $request->validated('ends_at'),
                'location' => $request->validated('location'),
                'organizer_name' => $request->validated('organizer_name'),
                'event_status' => $request->validated('event_status'),
                'publish_status' => $targetPublishStatus->value,
                'cover_media_id' => $coverId,
                'related_news_id' => $request->validated('related_news_id'),
                'created_by' => $actor->id,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'events',
            entityId: $event->id,
            summary: "Membuat agenda kegiatan: {$event->title}",
            newValues: ['publish_status' => $event->publish_status->value, 'event_status' => $event->event_status->value],
        );

        return redirect()
            ->route('admin.agenda.index')
            ->with('success', 'Agenda kegiatan berhasil disimpan.');
    }

    public function edit(Event $event): View
    {
        $newsOptions = NewsPost::published()->latest('published_at')->limit(30)->get(['id', 'title']);

        return view('admin.agenda.form', compact('event', 'newsOptions'));
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $event->publish_status->value;
        $targetPublishStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'events.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : Event::generateUniqueSlug($request->validated('title'), $event->id);

        DB::transaction(function () use ($request, $event, $actor, $targetPublishStatus, $slug): void {
            $data = [
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $this->sanitizer->clean($request->validated('description')),
                'starts_at' => $request->validated('starts_at'),
                'ends_at' => $request->validated('ends_at'),
                'location' => $request->validated('location'),
                'organizer_name' => $request->validated('organizer_name'),
                'event_status' => $request->validated('event_status'),
                'publish_status' => $targetPublishStatus->value,
                'related_news_id' => $request->validated('related_news_id'),
            ];

            if ($request->hasFile('cover')) {
                $data['cover_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $event->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'events',
            entityId: $event->id,
            summary: "Memperbarui agenda kegiatan: {$event->title}",
            oldValues: ['publish_status' => $oldStatus],
            newValues: ['publish_status' => $targetPublishStatus->value],
        );

        return redirect()
            ->route('admin.agenda.index')
            ->with('success', 'Agenda kegiatan berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $title = $event->title;
        $id = $event->id;
        $event->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'events',
            entityId: $id,
            summary: "Menghapus agenda kegiatan: {$title}",
        );

        return redirect()
            ->route('admin.agenda.index')
            ->with('success', 'Agenda kegiatan berhasil dihapus.');
    }
}
