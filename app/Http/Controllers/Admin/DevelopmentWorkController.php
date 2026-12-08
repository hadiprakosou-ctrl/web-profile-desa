<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Enums\VillageWorkStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveVillageWorkRequest;
use App\Http\Requests\Admin\SaveVillageWorkUpdateRequest;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BudgetReport;
use App\Models\VillageWork;
use App\Models\VillageWorkUpdate;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DevelopmentWorkController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContentWorkflowService $workflow,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(): View
    {
        $works = VillageWork::query()
            ->withCount('updates')
            ->with(['administrativeUnit', 'budgetReport', 'creator'])
            ->orderByDesc('fiscal_year')
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.pembangunan.index', compact('works'));
    }

    public function create(): View
    {
        $work = new VillageWork([
            'fiscal_year' => (int) date('Y'),
            'physical_progress_pct' => 0,
            'work_status' => VillageWorkStatus::Planned,
            'status' => ContentStatus::Draft,
        ]);

        return view('admin.pembangunan.form', array_merge(
            compact('work'),
            $this->formLookups()
        ));
    }

    public function store(SaveVillageWorkRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'works.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillageWork::generateUniqueSlug($request->validated('title'));

        $work = DB::transaction(function () use ($request, $actor, $targetStatus, $slug): VillageWork {
            $beforeId = $request->hasFile('before_media')
                ? $this->mediaStorage->uploadPublicImage(
                    file: $request->file('before_media'),
                    altText: 'Kondisi awal '.$request->validated('title'),
                    uploadedBy: $actor->id,
                )->id
                : null;

            $afterId = $request->hasFile('after_media')
                ? $this->mediaStorage->uploadPublicImage(
                    file: $request->file('after_media'),
                    altText: 'Kondisi progres '.$request->validated('title'),
                    uploadedBy: $actor->id,
                )->id
                : null;

            return VillageWork::query()->create([
                'fiscal_year' => $request->validated('fiscal_year'),
                'budget_report_id' => $request->validated('budget_report_id'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'sector' => $request->validated('sector'),
                'location_note' => $request->validated('location_note'),
                'executor_name' => $request->validated('executor_name'),
                'funding_source' => $request->validated('funding_source'),
                'budget_amount' => $request->validated('budget_amount'),
                'realized_amount' => $request->validated('realized_amount'),
                'physical_progress_pct' => $request->validated('physical_progress_pct'),
                'work_status' => $request->validated('work_status'),
                'start_date' => $request->validated('start_date'),
                'target_end_date' => $request->validated('target_end_date'),
                'completed_date' => $request->validated('completed_date'),
                'description' => $request->filled('description') ? $this->sanitizer->clean($request->validated('description')) : null,
                'before_media_id' => $beforeId,
                'after_media_id' => $afterId,
                'status' => $targetStatus->value,
                'created_by' => $actor->id,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_works',
            entityId: $work->id,
            summary: "Menambahkan kegiatan pembangunan '{$work->title}' TA {$work->fiscal_year} ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.pembangunan.edit', $work)
            ->with('success', 'Kegiatan pembangunan berhasil disimpan. Anda dapat mencatat log progres lapangan di bagian bawah.');
    }

    public function edit(VillageWork $work): View
    {
        $work->load(['updates.photoMedia', 'updates.recorder', 'beforeMedia', 'afterMedia']);

        return view('admin.pembangunan.form', array_merge(
            compact('work'),
            $this->formLookups()
        ));
    }

    public function update(SaveVillageWorkRequest $request, VillageWork $work): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $work->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'works.publish'
        );

        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : VillageWork::generateUniqueSlug($request->validated('title'), $work->id);

        DB::transaction(function () use ($request, $actor, $work, $targetStatus, $slug): void {
            $beforeId = $work->before_media_id;
            if ($request->hasFile('before_media')) {
                $beforeId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('before_media'),
                    altText: 'Kondisi awal '.$request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $afterId = $work->after_media_id;
            if ($request->hasFile('after_media')) {
                $afterId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('after_media'),
                    altText: 'Kondisi progres '.$request->validated('title'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $work->update([
                'fiscal_year' => $request->validated('fiscal_year'),
                'budget_report_id' => $request->validated('budget_report_id'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'title' => $request->validated('title'),
                'slug' => $slug,
                'sector' => $request->validated('sector'),
                'location_note' => $request->validated('location_note'),
                'executor_name' => $request->validated('executor_name'),
                'funding_source' => $request->validated('funding_source'),
                'budget_amount' => $request->validated('budget_amount'),
                'realized_amount' => $request->validated('realized_amount'),
                'physical_progress_pct' => $request->validated('physical_progress_pct'),
                'work_status' => $request->validated('work_status'),
                'start_date' => $request->validated('start_date'),
                'target_end_date' => $request->validated('target_end_date'),
                'completed_date' => $request->validated('completed_date'),
                'description' => $request->filled('description') ? $this->sanitizer->clean($request->validated('description')) : null,
                'before_media_id' => $beforeId,
                'after_media_id' => $afterId,
                'status' => $targetStatus->value,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : $work->reviewed_by,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : $work->reviewed_at,
                'published_at' => $targetStatus === ContentStatus::Published ? ($work->published_at ?? now()) : $work->published_at,
            ]);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_works',
            entityId: $work->id,
            summary: "Memperbarui kegiatan pembangunan '{$work->title}' ({$oldStatus} -> {$targetStatus->value})",
        );

        return redirect()
            ->route('admin.pembangunan.edit', $work)
            ->with('success', 'Data kegiatan pembangunan berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, VillageWork $work): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $work->status->value;
        $targetStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'works.review',
            'works.publish'
        );

        $work->update([
            'status' => $targetStatus->value,
            'rejection_note' => $targetStatus === ContentStatus::Rejected ? $request->validated('note') : null,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'published_at' => $targetStatus === ContentStatus::Published ? ($work->published_at ?? now()) : $work->published_at,
        ]);

        $this->audit->record(
            action: 'review_'.$request->validated('decision'),
            entityType: 'village_works',
            entityId: $work->id,
            summary: "Review monitoring pembangunan '{$work->title}': {$oldStatus} -> {$targetStatus->value}",
        );

        return redirect()
            ->route('admin.pembangunan.edit', $work)
            ->with('success', "Status monitoring pembangunan diperbarui menjadi {$targetStatus->label()}.");
    }

    public function storeUpdate(SaveVillageWorkUpdateRequest $request, VillageWork $work): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $this->ensureCanMutateUpdates($work, $actor);

        $update = DB::transaction(function () use ($request, $actor, $work): VillageWorkUpdate {
            $photoId = $request->hasFile('photo_media')
                ? $this->mediaStorage->uploadPublicImage(
                    file: $request->file('photo_media'),
                    altText: 'Progres '.$work->title,
                    uploadedBy: $actor->id,
                )->id
                : null;

            $created = VillageWorkUpdate::query()->create([
                'village_work_id' => $work->id,
                'report_date' => $request->validated('report_date'),
                'progress_pct' => $request->validated('progress_pct'),
                'spent_amount' => $request->validated('spent_amount'),
                'summary' => $request->validated('summary'),
                'photo_media_id' => $photoId,
                'recorded_by' => $actor->id,
            ]);

            $newPct = max((int) $work->physical_progress_pct, (int) $created->progress_pct);
            $newSpent = max((int) $work->realized_amount, (int) $created->spent_amount);
            $newWorkStatus = $newPct >= 100
                ? VillageWorkStatus::Completed
                : ($work->work_status === VillageWorkStatus::Planned && $newPct > 0 ? VillageWorkStatus::Ongoing : $work->work_status);

            $work->update([
                'physical_progress_pct' => $newPct,
                'realized_amount' => $newSpent,
                'work_status' => $newWorkStatus->value,
                'completed_date' => $newPct >= 100 ? ($work->completed_date ?? $created->report_date) : $work->completed_date,
            ]);

            return $created;
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_work_updates',
            entityId: $update->id,
            summary: "Mencatat progres lapangan {$update->progress_pct}% untuk '{$work->title}'",
        );

        return redirect()
            ->route('admin.pembangunan.edit', $work)
            ->with('success', 'Laporan progres lapangan berhasil dicatat.');
    }

    public function destroyUpdate(VillageWork $work, VillageWorkUpdate $update): RedirectResponse
    {
        abort_unless($update->village_work_id === $work->id, 404);
        /** @var AdminUser|null $actor */
        $actor = Auth::guard('admin')->user();
        $this->ensureCanMutateUpdates($work, $actor);

        $summary = $update->summary;
        $update->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'village_work_updates',
            entityId: $update->id,
            summary: "Menghapus log progres '{$summary}' dari '{$work->title}'",
        );

        return redirect()
            ->route('admin.pembangunan.edit', $work)
            ->with('success', 'Log progres lapangan dihapus.');
    }

    private function ensureCanMutateUpdates(VillageWork $work, ?AdminUser $actor): void
    {
        if ($work->status === ContentStatus::Published && (! $actor || ! $actor->can('works.publish'))) {
            abort(403, 'Log progres proyek yang sudah terbit hanya dapat diubah oleh Editor atau Super Admin.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(): array
    {
        return [
            'budgetReports' => BudgetReport::query()->orderByDesc('fiscal_year')->get(['id', 'fiscal_year', 'title']),
            'dusuns' => AdministrativeUnit::query()
                ->where('unit_type', AdministrativeUnitType::Dusun->value)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'workStatuses' => VillageWorkStatus::cases(),
        ];
    }
}
