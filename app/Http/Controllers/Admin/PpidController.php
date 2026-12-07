<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\PpidClassification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePpidItemRequest;
use App\Models\AdminUser;
use App\Models\PpidInformationItem;
use App\Models\PublicDocument;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PpidController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $items = PpidInformationItem::query()
            ->with('document')
            ->orderByDesc('published_year')
            ->orderBy('title')
            ->paginate(15);

        return view('admin.ppid.index', compact('items'));
    }

    public function create(): View
    {
        $item = new PpidInformationItem([
            'published_year' => (int) date('Y'),
            'status' => ContentStatus::Draft,
        ]);

        return view('admin.ppid.form', [
            'item' => $item,
            'classifications' => PpidClassification::cases(),
            'documents' => PublicDocument::publishedPublic()->orderByDesc('document_year')->get(['id', 'title', 'document_year']),
        ]);
    }

    public function store(SavePpidItemRequest $request): RedirectResponse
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
            : PpidInformationItem::generateUniqueSlug($request->validated('title'));

        $item = PpidInformationItem::query()->create([
            'title' => $request->validated('title'),
            'slug' => $slug,
            'classification' => $request->validated('classification'),
            'responsible_unit' => $request->validated('responsible_unit'),
            'summary' => $request->validated('summary'),
            'document_id' => $request->validated('document_id'),
            'external_url' => $request->validated('external_url'),
            'published_year' => $request->validated('published_year'),
            'status' => $targetStatus->value,
            'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
            'created_by' => $actor->id,
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'ppid_information_items',
            entityId: $item->id,
            summary: "Menambahkan daftar informasi PPID '{$item->title}' ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.ppid.index')
            ->with('success', 'Item informasi publik PPID berhasil disimpan.');
    }

    public function edit(PpidInformationItem $ppid): View
    {
        return view('admin.ppid.form', [
            'item' => $ppid,
            'classifications' => PpidClassification::cases(),
            'documents' => PublicDocument::publishedPublic()->orderByDesc('document_year')->get(['id', 'title', 'document_year']),
        ]);
    }

    public function update(SavePpidItemRequest $request, PpidInformationItem $ppid): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $ppid->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'services.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : PpidInformationItem::generateUniqueSlug($request->validated('title'), $ppid->id);

        $ppid->update([
            'title' => $request->validated('title'),
            'slug' => $slug,
            'classification' => $request->validated('classification'),
            'responsible_unit' => $request->validated('responsible_unit'),
            'summary' => $request->validated('summary'),
            'document_id' => $request->validated('document_id'),
            'external_url' => $request->validated('external_url'),
            'published_year' => $request->validated('published_year'),
            'status' => $targetStatus->value,
            'published_at' => $targetStatus === ContentStatus::Published ? ($ppid->published_at ?? now()) : $ppid->published_at,
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'ppid_information_items',
            entityId: $ppid->id,
            summary: "Memperbarui item PPID '{$ppid->title}' ({$oldStatus} -> {$targetStatus->value})",
        );

        return redirect()
            ->route('admin.ppid.index')
            ->with('success', 'Item informasi publik PPID berhasil diperbarui.');
    }

    public function destroy(PpidInformationItem $ppid): RedirectResponse
    {
        $title = $ppid->title;
        $ppidId = $ppid->id;
        $ppid->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'ppid_information_items',
            entityId: $ppidId,
            summary: "Menghapus item PPID '{$title}'",
        );

        return redirect()
            ->route('admin.ppid.index')
            ->with('success', 'Item informasi PPID dihapus.');
    }
}
