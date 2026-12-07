<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveVillageVideoRequest;
use App\Models\AdminUser;
use App\Models\VillageVideo;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $videos = VillageVideo::query()
            ->with(['thumbnailMedia', 'creator'])
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.video.index', compact('videos'));
    }

    public function create(): View
    {
        $video = new VillageVideo(['status' => ContentStatus::Draft]);

        return view('admin.video.form', compact('video'));
    }

    public function store(SaveVillageVideoRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'videos.manage'
        );

        $embedId = VillageVideo::extractYoutubeId($request->validated('external_url'));
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillageVideo::generateUniqueSlug($request->validated('title'));

        $video = DB::transaction(function () use ($request, $actor, $targetStatus, $embedId, $slug): VillageVideo {
            $thumbId = null;
            if ($request->hasFile('thumbnail')) {
                $thumbId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('thumbnail'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return VillageVideo::query()->create([
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'provider' => 'youtube',
                'external_url' => $request->validated('external_url'),
                'embed_id' => (string) $embedId,
                'thumbnail_media_id' => $thumbId,
                'duration_seconds' => $request->validated('duration_seconds'),
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'created_by' => $actor->id,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_videos',
            entityId: $video->id,
            summary: "Menambahkan video desa: {$video->title}",
        );

        return redirect()
            ->route('admin.video.index')
            ->with('success', 'Video desa berhasil disimpan.');
    }

    public function edit(VillageVideo $video): View
    {
        return view('admin.video.form', compact('video'));
    }

    public function update(SaveVillageVideoRequest $request, VillageVideo $video): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'videos.manage'
        );

        $embedId = VillageVideo::extractYoutubeId($request->validated('external_url'));
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillageVideo::generateUniqueSlug($request->validated('title'), $video->id);

        DB::transaction(function () use ($request, $video, $actor, $targetStatus, $embedId, $slug): void {
            $data = [
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'external_url' => $request->validated('external_url'),
                'embed_id' => (string) $embedId,
                'duration_seconds' => $request->validated('duration_seconds'),
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? ($video->published_at ?? now()) : $video->published_at,
            ];

            if ($request->hasFile('thumbnail')) {
                $data['thumbnail_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('thumbnail'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $video->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_videos',
            entityId: $video->id,
            summary: "Memperbarui video desa: {$video->title}",
        );

        return redirect()
            ->route('admin.video.index')
            ->with('success', 'Video desa berhasil diperbarui.');
    }

    public function destroy(VillageVideo $video): RedirectResponse
    {
        $title = $video->title;
        $id = $video->id;
        $video->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'village_videos',
            entityId: $id,
            summary: "Menghapus video desa: {$title}",
        );

        return redirect()
            ->route('admin.video.index')
            ->with('success', 'Video desa berhasil dihapus.');
    }
}
