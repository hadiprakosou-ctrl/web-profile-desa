<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveGalleryAlbumRequest;
use App\Http\Requests\Admin\SaveGalleryItemRequest;
use App\Models\AdminUser;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $albums = GalleryAlbum::query()
            ->with(['coverMedia', 'creator'])
            ->withCount('items')
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.galeri.index', compact('albums'));
    }

    public function create(): View
    {
        $album = new GalleryAlbum(['status' => ContentStatus::Draft]);

        return view('admin.galeri.form', compact('album'));
    }

    public function store(SaveGalleryAlbumRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'gallery.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : GalleryAlbum::generateUniqueSlug($request->validated('title'));

        $album = DB::transaction(function () use ($request, $actor, $targetStatus, $slug): GalleryAlbum {
            $coverId = null;
            if ($request->hasFile('cover')) {
                $coverId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return GalleryAlbum::query()->create([
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'category' => $request->validated('category'),
                'event_date' => $request->validated('event_date'),
                'location' => $request->validated('location'),
                'cover_media_id' => $coverId,
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'created_by' => $actor->id,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'gallery_albums',
            entityId: $album->id,
            summary: "Membuat album galeri: {$album->title}",
        );

        return redirect()
            ->route('admin.galeri.edit', $album)
            ->with('success', 'Album galeri berhasil dibuat. Tambahkan foto kegiatan di bawah.');
    }

    public function edit(GalleryAlbum $album): View
    {
        $album->load(['items.mediaAsset', 'coverMedia']);

        return view('admin.galeri.form', compact('album'));
    }

    public function update(SaveGalleryAlbumRequest $request, GalleryAlbum $album): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'gallery.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : GalleryAlbum::generateUniqueSlug($request->validated('title'), $album->id);

        DB::transaction(function () use ($request, $album, $actor, $targetStatus, $slug): void {
            $data = [
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'category' => $request->validated('category'),
                'event_date' => $request->validated('event_date'),
                'location' => $request->validated('location'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? ($album->published_at ?? now()) : $album->published_at,
            ];

            if ($request->hasFile('cover')) {
                $data['cover_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $album->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'gallery_albums',
            entityId: $album->id,
            summary: "Memperbarui album galeri: {$album->title}",
        );

        return redirect()
            ->route('admin.galeri.edit', $album)
            ->with('success', 'Album galeri berhasil diperbarui.');
    }

    public function storeItem(SaveGalleryItemRequest $request, GalleryAlbum $album): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();

        $asset = $this->mediaStorage->uploadPublicImage(
            file: $request->file('photo'),
            altText: $request->validated('alt_text'),
            caption: $request->validated('caption'),
            uploadedBy: $actor->id,
        );

        $item = GalleryItem::query()->create([
            'album_id' => $album->id,
            'media_asset_id' => $asset->id,
            'caption' => $request->validated('caption'),
            'alt_text' => $request->validated('alt_text'),
            'photographer_credit' => $request->validated('photographer_credit'),
            'sort_order' => $request->validated('sort_order'),
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'gallery_items',
            entityId: $item->id,
            summary: "Menambahkan foto ke album {$album->title}",
        );

        return redirect()
            ->route('admin.galeri.edit', $album)
            ->with('success', 'Foto berhasil ditambahkan ke album.');
    }

    public function destroyItem(GalleryAlbum $album, GalleryItem $item): RedirectResponse
    {
        if ($item->album_id !== $album->id) {
            abort(404);
        }

        $asset = $item->mediaAsset;
        $itemId = $item->id;
        $item->delete();

        if ($asset && Auth::guard('admin')->user()?->can('media.delete')) {
            $this->mediaStorage->deleteIfUnreferenced($asset);
        }

        $this->audit->record(
            action: 'delete',
            entityType: 'gallery_items',
            entityId: $itemId,
            summary: "Menghapus foto dari album {$album->title}",
        );

        return redirect()
            ->route('admin.galeri.edit', $album)
            ->with('success', 'Foto berhasil dihapus dari album.');
    }

    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        $title = $album->title;
        $id = $album->id;
        $album->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'gallery_albums',
            entityId: $id,
            summary: "Menghapus album galeri: {$title}",
        );

        return redirect()
            ->route('admin.galeri.index')
            ->with('success', 'Album galeri berhasil dihapus.');
    }
}
