<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SavePublicDocumentRequest;
use App\Models\AdminUser;
use App\Models\DocumentCategory;
use App\Models\PublicDocument;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $documents = PublicDocument::query()
            ->with(['category', 'mediaAsset', 'creator', 'reviewer'])
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.dokumen.index', compact('documents'));
    }

    public function create(): View
    {
        $document = new PublicDocument([
            'status' => ContentStatus::Draft,
            'visibility' => 'private',
            'document_year' => (int) date('Y'),
        ]);
        $categories = DocumentCategory::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.dokumen.form', compact('document', 'categories'));
    }

    public function store(SavePublicDocumentRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'documents.publish'
        );

        // Visibility 'public' hanya boleh aktif jika actor punya permission publish dan status akhir Published
        $visibility = ($targetStatus === ContentStatus::Published && $request->validated('visibility') === 'public')
            ? 'public'
            : 'private';

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : PublicDocument::generateUniqueSlug($request->validated('title'));

        $document = DB::transaction(function () use ($request, $actor, $targetStatus, $visibility, $slug): PublicDocument {
            $asset = $this->mediaStorage->uploadPrivateDocument(
                file: $request->file('document_file'),
                altText: $request->validated('title'),
                uploadedBy: $actor->id,
            );

            return PublicDocument::query()->create([
                'category_id' => $request->validated('category_id'),
                'media_asset_id' => $asset->id,
                'title' => $request->validated('title'),
                'slug' => $slug,
                'document_number' => $request->validated('document_number'),
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'document_year' => $request->validated('document_year'),
                'document_date' => $request->validated('document_date'),
                'visibility' => $visibility,
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'created_by' => $actor->id,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'public_documents',
            entityId: $document->id,
            summary: "Mengunggah dokumen ke private storage: {$document->title} ({$targetStatus->label()})",
            newValues: ['status' => $document->status->value, 'visibility' => $document->visibility],
        );

        return redirect()
            ->route('admin.dokumen.index')
            ->with('success', 'Dokumen berhasil disimpan di private storage.');
    }

    public function edit(PublicDocument $document): View
    {
        $categories = DocumentCategory::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.dokumen.form', compact('document', 'categories'));
    }

    public function update(SavePublicDocumentRequest $request, PublicDocument $document): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $document->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'documents.publish'
        );

        $visibility = ($targetStatus === ContentStatus::Published && $request->validated('visibility') === 'public')
            ? 'public'
            : ($targetStatus === ContentStatus::Archived ? 'private' : $request->validated('visibility'));

        if (! $actor->can('documents.publish') && $targetStatus !== ContentStatus::Published) {
            $visibility = 'private';
        }

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : PublicDocument::generateUniqueSlug($request->validated('title'), $document->id);

        DB::transaction(function () use ($request, $document, $actor, $targetStatus, $visibility, $slug): void {
            $data = [
                'category_id' => $request->validated('category_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'document_number' => $request->validated('document_number'),
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'document_year' => $request->validated('document_year'),
                'document_date' => $request->validated('document_date'),
                'visibility' => $visibility,
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'rejection_note' => $targetStatus === ContentStatus::Rejected ? $document->rejection_note : null,
            ];

            if ($targetStatus === ContentStatus::Published) {
                $data['reviewed_by'] = $actor->id;
                $data['reviewed_at'] = now();
                $data['published_at'] = $document->published_at ?? now();
            }

            if ($request->hasFile('document_file')) {
                $data['media_asset_id'] = $this->mediaStorage->uploadPrivateDocument(
                    file: $request->file('document_file'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $document->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'public_documents',
            entityId: $document->id,
            summary: "Memperbarui dokumen: {$document->title} ({$targetStatus->label()})",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $targetStatus->value, 'visibility' => $visibility],
        );

        return redirect()
            ->route('admin.dokumen.index')
            ->with('success', 'Metadata dokumen berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, PublicDocument $document): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $document->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'documents.review',
            'documents.publish'
        );

        $nextVisibility = match ($nextStatus) {
            ContentStatus::Published => 'public',
            ContentStatus::Archived, ContentStatus::Rejected => 'private',
            default => $document->visibility,
        };

        $document->update([
            'status' => $nextStatus->value,
            'visibility' => $nextVisibility,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
            'published_at' => $nextStatus === ContentStatus::Published ? ($document->published_at ?? now()) : $document->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'public_documents',
            entityId: $document->id,
            summary: "Review dokumen ({$nextStatus->label()}): {$document->title}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus->value, 'visibility' => $nextVisibility],
        );

        return redirect()
            ->route('admin.dokumen.index')
            ->with('success', "Status dokumen diperbarui menjadi {$nextStatus->label()}.");
    }

    public function downloadInternal(PublicDocument $document): StreamedResponse
    {
        $asset = $document->mediaAsset;
        $disk = Storage::disk('private');

        if (! $asset || ! $disk->exists($asset->storage_path)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($asset->stored_name, PATHINFO_EXTENSION) ?: 'pdf');

        return $disk->download($asset->storage_path, $document->slug.'.'.$extension, [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
