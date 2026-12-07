<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\ServiceGuideCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveServiceGuideRequest;
use App\Models\AdminUser;
use App\Models\PublicDocument;
use App\Models\PublicServiceGuide;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ServiceGuideController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $guides = PublicServiceGuide::query()
            ->with('formDocument')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(15);

        return view('admin.layanan.index', compact('guides'));
    }

    public function create(): View
    {
        $guide = new PublicServiceGuide([
            'sort_order' => 1,
            'fee_note' => 'Gratis (Rp 0)',
            'estimated_duration' => '1 Hari Kerja',
            'status' => ContentStatus::Draft,
        ]);

        return view('admin.layanan.form', [
            'guide' => $guide,
            'categories' => ServiceGuideCategory::cases(),
            'documents' => PublicDocument::publishedPublic()->orderByDesc('document_year')->get(['id', 'title', 'document_year']),
        ]);
    }

    public function store(SaveServiceGuideRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'services.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : PublicServiceGuide::generateUniqueSlug($request->validated('title'));

        $guide = PublicServiceGuide::query()->create([
            'title' => $request->validated('title'),
            'slug' => $slug,
            'category' => $request->validated('category'),
            'summary' => $request->validated('summary'),
            'requirements_json' => $this->linesToArray($request->validated('requirements_text')),
            'steps_json' => $this->linesToArray($request->validated('steps_text')),
            'estimated_duration' => $request->validated('estimated_duration'),
            'fee_note' => $request->validated('fee_note'),
            'service_hours' => $request->validated('service_hours'),
            'form_document_id' => $request->validated('form_document_id'),
            'sort_order' => $request->validated('sort_order'),
            'status' => $targetStatus->value,
            'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
            'created_by' => $actor->id,
            'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'public_service_guides',
            entityId: $guide->id,
            summary: "Menambahkan panduan layanan '{$guide->title}' ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.layanan.index')
            ->with('success', 'Panduan persyaratan layanan berhasil disimpan.');
    }

    public function edit(PublicServiceGuide $guide): View
    {
        return view('admin.layanan.form', [
            'guide' => $guide,
            'categories' => ServiceGuideCategory::cases(),
            'documents' => PublicDocument::publishedPublic()->orderByDesc('document_year')->get(['id', 'title', 'document_year']),
        ]);
    }

    public function update(SaveServiceGuideRequest $request, PublicServiceGuide $guide): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $guide->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'services.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : PublicServiceGuide::generateUniqueSlug($request->validated('title'), $guide->id);

        $guide->update([
            'title' => $request->validated('title'),
            'slug' => $slug,
            'category' => $request->validated('category'),
            'summary' => $request->validated('summary'),
            'requirements_json' => $this->linesToArray($request->validated('requirements_text')),
            'steps_json' => $this->linesToArray($request->validated('steps_text')),
            'estimated_duration' => $request->validated('estimated_duration'),
            'fee_note' => $request->validated('fee_note'),
            'service_hours' => $request->validated('service_hours'),
            'form_document_id' => $request->validated('form_document_id'),
            'sort_order' => $request->validated('sort_order'),
            'status' => $targetStatus->value,
            'published_at' => $targetStatus === ContentStatus::Published ? ($guide->published_at ?? now()) : $guide->published_at,
            'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : $guide->reviewed_by,
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'public_service_guides',
            entityId: $guide->id,
            summary: "Memperbarui panduan layanan '{$guide->title}' ({$oldStatus} -> {$targetStatus->value})",
        );

        return redirect()
            ->route('admin.layanan.index')
            ->with('success', 'Panduan persyaratan layanan berhasil diperbarui.');
    }

    public function destroy(PublicServiceGuide $guide): RedirectResponse
    {
        $title = $guide->title;
        $guideId = $guide->id;
        $guide->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'public_service_guides',
            entityId: $guideId,
            summary: "Menghapus panduan layanan '{$title}'",
        );

        return redirect()
            ->route('admin.layanan.index')
            ->with('success', 'Panduan layanan dihapus.');
    }

    /**
     * @return array<int, string>
     */
    private function linesToArray(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $line) => $line !== ''));
    }
}
