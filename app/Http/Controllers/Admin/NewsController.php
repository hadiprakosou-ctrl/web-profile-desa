<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveNewsPostRequest;
use App\Models\AdminUser;
use App\Models\NewsCategory;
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

class NewsController extends Controller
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
        [$search, $searchableText] = $this->normalizeSearchQuery($request);

        $validStatuses = array_map(fn (ContentStatus $s) => $s->value, ContentStatus::cases());

        $posts = NewsPost::query()
            ->with(['category', 'author', 'reviewer', 'thumbnailMedia'])
            ->when(in_array($status, $validStatuses, true), fn ($q) => $q->where('status', $status))
            ->when($searchableText !== '', fn ($q) => $q->where('title', 'like', '%'.$searchableText.'%'))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $statusCounts = NewsPost::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return view('admin.berita.index', compact('posts', 'status', 'search', 'statusCounts'));
    }

    public function create(): View
    {
        $post = new NewsPost(['status' => ContentStatus::Draft]);
        $categories = NewsCategory::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.berita.form', compact('post', 'categories'));
    }

    public function store(SaveNewsPostRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'news.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : NewsPost::generateUniqueSlug($request->validated('title'));

        $post = DB::transaction(function () use ($request, $actor, $targetStatus, $slug): NewsPost {
            $thumbnailId = null;
            if ($request->hasFile('thumbnail')) {
                $thumbnailId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('thumbnail'),
                    altText: $request->input('thumbnail_alt') ?: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $publishedAt = $request->filled('published_at')
                ? $request->date('published_at')
                : ($targetStatus === ContentStatus::Published ? now() : null);

            return NewsPost::query()->create([
                'category_id' => $request->validated('category_id'),
                'author_id' => $actor->id,
                'title' => $request->validated('title'),
                'slug' => $slug,
                'excerpt' => $request->validated('excerpt'),
                'body' => $this->sanitizer->clean($request->validated('body')),
                'thumbnail_media_id' => $thumbnailId,
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $publishedAt,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'meta_title' => $request->validated('meta_title'),
                'meta_description' => $request->validated('meta_description'),
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'news_posts',
            entityId: $post->id,
            summary: "Membuat berita: {$post->title} ({$targetStatus->label()})",
            newValues: ['status' => $post->status->value, 'slug' => $post->slug],
        );

        return redirect()
            ->route('admin.berita.index')
            ->with('success', 'Berita desa berhasil disimpan.');
    }

    public function edit(NewsPost $news): View
    {
        $categories = NewsCategory::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.berita.form', [
            'post' => $news,
            'categories' => $categories,
        ]);
    }

    public function update(SaveNewsPostRequest $request, NewsPost $news): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $news->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'news.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : NewsPost::generateUniqueSlug($request->validated('title'), $news->id);

        DB::transaction(function () use ($request, $news, $actor, $targetStatus, $slug): void {
            $data = [
                'category_id' => $request->validated('category_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'excerpt' => $request->validated('excerpt'),
                'body' => $this->sanitizer->clean($request->validated('body')),
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'meta_title' => $request->validated('meta_title'),
                'meta_description' => $request->validated('meta_description'),
                'rejection_note' => $targetStatus === ContentStatus::Rejected ? $news->rejection_note : null,
            ];

            if ($request->filled('published_at')) {
                $data['published_at'] = $request->date('published_at');
            } elseif ($targetStatus === ContentStatus::Published && $news->published_at === null) {
                $data['published_at'] = now();
            }

            if ($targetStatus === ContentStatus::Published) {
                $data['reviewed_by'] = $actor->id;
                $data['reviewed_at'] = now();
            }

            if ($request->hasFile('thumbnail')) {
                $data['thumbnail_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('thumbnail'),
                    altText: $request->input('thumbnail_alt') ?: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $news->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'news_posts',
            entityId: $news->id,
            summary: "Memperbarui berita: {$news->title} ({$targetStatus->label()})",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $targetStatus->value],
        );

        return redirect()
            ->route('admin.berita.index')
            ->with('success', 'Berita desa berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, NewsPost $news): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $news->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'news.review',
            'news.publish'
        );

        $news->update([
            'status' => $nextStatus->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
            'published_at' => $nextStatus === ContentStatus::Published ? ($news->published_at ?? now()) : $news->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'news_posts',
            entityId: $news->id,
            summary: "Review berita ({$nextStatus->label()}): {$news->title}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus->value, 'rejection_note' => $news->rejection_note],
        );

        return redirect()
            ->route('admin.berita.index')
            ->with('success', "Status berita diperbarui menjadi {$nextStatus->label()}.");
    }

    public function destroy(NewsPost $news): RedirectResponse
    {
        $title = $news->title;
        $id = $news->id;
        $news->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'news_posts',
            entityId: $id,
            summary: "Menghapus (soft delete) berita: {$title}",
        );

        return redirect()
            ->route('admin.berita.index')
            ->with('success', 'Berita berhasil dipindahkan ke arsip terhapus.');
    }
}
