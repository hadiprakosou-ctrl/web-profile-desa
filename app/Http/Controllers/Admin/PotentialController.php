<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveVillagePotentialRequest;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\PotentialCategory;
use App\Models\VillagePotential;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PotentialController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $potentials = VillagePotential::query()
            ->with(['category', 'administrativeUnit', 'coverMedia'])
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.potensi.index', compact('potentials'));
    }

    public function create(): View
    {
        $potential = new VillagePotential(['status' => ContentStatus::Draft]);
        $categories = PotentialCategory::query()->where('is_active', true)->orderBy('name')->get();
        $units = AdministrativeUnit::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.potensi.form', compact('potential', 'categories', 'units'));
    }

    public function store(SaveVillagePotentialRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'potential.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillagePotential::generateUniqueSlug($request->validated('title'));

        $potential = DB::transaction(function () use ($request, $actor, $targetStatus, $slug): VillagePotential {
            $coverId = null;
            if ($request->hasFile('cover')) {
                $coverId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return VillagePotential::query()->create([
                'category_id' => $request->validated('category_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $this->sanitizer->clean($request->validated('description')),
                'location' => $request->validated('location'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'cover_media_id' => $coverId,
                'source_note' => $request->validated('source_note'),
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_potentials',
            entityId: $potential->id,
            summary: "Menambahkan potensi desa: {$potential->title}",
        );

        return redirect()
            ->route('admin.potensi.index')
            ->with('success', 'Potensi desa berhasil disimpan.');
    }

    public function edit(VillagePotential $potential): View
    {
        $categories = PotentialCategory::query()->where('is_active', true)->orderBy('name')->get();
        $units = AdministrativeUnit::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.potensi.form', compact('potential', 'categories', 'units'));
    }

    public function update(SaveVillagePotentialRequest $request, VillagePotential $potential): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'potential.manage'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillagePotential::generateUniqueSlug($request->validated('title'), $potential->id);

        DB::transaction(function () use ($request, $potential, $actor, $targetStatus, $slug): void {
            $data = [
                'category_id' => $request->validated('category_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'description' => $this->sanitizer->clean($request->validated('description')),
                'location' => $request->validated('location'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'source_note' => $request->validated('source_note'),
                'is_featured' => $request->boolean('is_featured'),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? ($potential->published_at ?? now()) : $potential->published_at,
            ];

            if ($request->hasFile('cover')) {
                $data['cover_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $potential->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_potentials',
            entityId: $potential->id,
            summary: "Memperbarui potensi desa: {$potential->title}",
        );

        return redirect()
            ->route('admin.potensi.index')
            ->with('success', 'Potensi desa berhasil diperbarui.');
    }

    public function destroy(VillagePotential $potential): RedirectResponse
    {
        $title = $potential->title;
        $id = $potential->id;
        $potential->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'village_potentials',
            entityId: $id,
            summary: "Menghapus potensi desa: {$title}",
        );

        return redirect()
            ->route('admin.potensi.index')
            ->with('success', 'Potensi desa berhasil dihapus.');
    }
}
