<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveDemographicBreakdownRequest;
use App\Http\Requests\Admin\SaveDemographicSnapshotRequest;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $smallCellThreshold = max(2, (int) config('desa.statistics.small_cell_threshold', 5));
        $snapshots = DemographicSnapshot::query()
            ->withCount([
                'breakdowns',
                'breakdowns as small_cell_breakdowns_count' => fn ($query) => $query->where('population_count', '<', $smallCellThreshold),
            ])
            ->with(['creator', 'reviewer'])
            ->orderByDesc('period_year')
            ->orderByDesc('period_date')
            ->paginate(12);

        return view('admin.statistik.index', compact('snapshots'));
    }

    public function create(): View
    {
        $snapshot = new DemographicSnapshot(['status' => ContentStatus::Draft]);

        return view('admin.statistik.form', compact('snapshot'));
    }

    public function store(SaveDemographicSnapshotRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'statistics.publish'
        );

        $snapshot = DemographicSnapshot::query()->create([
            'period_year' => $request->validated('period_year'),
            'period_key' => $request->validated('period_key'),
            'period_date' => $request->validated('period_date'),
            'population_total' => $request->validated('population_total'),
            'male_total' => $request->validated('male_total'),
            'female_total' => $request->validated('female_total'),
            'household_total' => $request->validated('household_total'),
            'source_note' => $request->validated('source_note'),
            'indicator_notes' => $request->validated('indicator_notes'),
            'status' => $targetStatus->value,
            'created_by' => $actor->id,
            'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
            'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
            'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'demographic_snapshots',
            entityId: $snapshot->id,
            summary: "Membuat snapshot statistik {$snapshot->periodLabel()} ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.statistik.edit', $snapshot)
            ->with('success', 'Snapshot statistik berhasil disimpan. Anda dapat menambahkan rincian dimensi di bawah.');
    }

    public function edit(DemographicSnapshot $snapshot): View
    {
        $snapshot->load(['breakdowns' => fn ($q) => $q->with('administrativeUnit')->orderBy('dimension')->orderBy('sort_order')]);
        $units = AdministrativeUnit::query()->where('is_active', true)->orderBy('unit_type')->orderBy('sort_order')->get();
        $smallCellThreshold = max(2, (int) config('desa.statistics.small_cell_threshold', 5));
        $smallCellBreakdownCount = $snapshot->breakdowns
            ->filter(fn (DemographicBreakdown $row): bool => $row->population_count < $smallCellThreshold)
            ->count();

        return view('admin.statistik.form', compact('snapshot', 'units', 'smallCellThreshold', 'smallCellBreakdownCount'));
    }

    public function update(SaveDemographicSnapshotRequest $request, DemographicSnapshot $snapshot): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $snapshot->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'statistics.publish'
        );

        $data = [
            'period_year' => $request->validated('period_year'),
            'period_key' => $request->validated('period_key'),
            'period_date' => $request->validated('period_date'),
            'population_total' => $request->validated('population_total'),
            'male_total' => $request->validated('male_total'),
            'female_total' => $request->validated('female_total'),
            'household_total' => $request->validated('household_total'),
            'source_note' => $request->validated('source_note'),
            'indicator_notes' => $request->validated('indicator_notes'),
            'status' => $targetStatus->value,
            'rejection_note' => $targetStatus === ContentStatus::Rejected ? $snapshot->rejection_note : null,
        ];

        if ($targetStatus === ContentStatus::Published) {
            $data['reviewed_by'] = $actor->id;
            $data['reviewed_at'] = now();
            $data['published_at'] = $snapshot->published_at ?? now();
        }

        $snapshot->update($data);

        $this->audit->record(
            action: 'update',
            entityType: 'demographic_snapshots',
            entityId: $snapshot->id,
            summary: "Memperbarui snapshot statistik {$snapshot->periodLabel()}",
            oldValues: ['status' => $oldStatus],
            newValues: [
                'status' => $targetStatus->value,
                'privacy_review_confirmed' => $request->boolean('privacy_review_confirmed'),
            ],
        );

        return redirect()
            ->route('admin.statistik.edit', $snapshot)
            ->with('success', 'Snapshot statistik berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, DemographicSnapshot $snapshot): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $snapshot->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'statistics.review',
            'statistics.publish'
        );

        $privacyReviewConfirmed = false;
        if ($nextStatus === ContentStatus::Published && $this->hasSmallCells($snapshot)) {
            validator($request->all(), [
                'privacy_review_confirmed' => ['accepted'],
            ], [
                'privacy_review_confirmed.accepted' => 'Konfirmasikan telaah privasi rincian kecil sebelum menerbitkan statistik.',
            ])->validate();
            $privacyReviewConfirmed = true;
        }

        $snapshot->update([
            'status' => $nextStatus->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
            'published_at' => $nextStatus === ContentStatus::Published ? ($snapshot->published_at ?? now()) : $snapshot->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'demographic_snapshots',
            entityId: $snapshot->id,
            summary: "Review statistik {$snapshot->periodLabel()} ({$nextStatus->label()})",
            oldValues: ['status' => $oldStatus],
            newValues: [
                'status' => $nextStatus->value,
                'privacy_review_confirmed' => $privacyReviewConfirmed,
            ],
        );

        return redirect()
            ->route('admin.statistik.index')
            ->with('success', "Status statistik diperbarui menjadi {$nextStatus->label()}.");
    }

    public function storeBreakdown(SaveDemographicBreakdownRequest $request, DemographicSnapshot $snapshot): RedirectResponse
    {
        $this->ensureCanMutateBreakdowns($snapshot);

        $breakdown = DemographicBreakdown::query()->updateOrCreate(
            [
                'snapshot_id' => $snapshot->id,
                'dimension' => $request->validated('dimension'),
                'category_name' => $request->validated('category_name'),
            ],
            [
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'population_count' => $request->validated('population_count'),
                'sort_order' => $request->validated('sort_order'),
            ]
        );

        $this->audit->record(
            action: 'update',
            entityType: 'demographic_breakdowns',
            entityId: $breakdown->id,
            summary: "Menyimpan rincian statistik {$breakdown->category_name} pada {$snapshot->periodLabel()}",
        );

        return redirect()
            ->route('admin.statistik.edit', $snapshot)
            ->with('success', 'Rincian statistik berhasil disimpan.');
    }

    public function updateBreakdown(
        SaveDemographicBreakdownRequest $request,
        DemographicSnapshot $snapshot,
        DemographicBreakdown $breakdown,
    ): RedirectResponse {
        if ($breakdown->snapshot_id !== $snapshot->id) {
            abort(404);
        }

        $this->ensureCanMutateBreakdowns($snapshot);

        $oldValues = [
            'dimension' => $breakdown->dimension->value,
            'category_name' => $breakdown->category_name,
            'population_count' => $breakdown->population_count,
            'sort_order' => $breakdown->sort_order,
        ];

        $breakdown->update([
            'dimension' => $request->validated('dimension'),
            'category_name' => $request->validated('category_name'),
            'administrative_unit_id' => $request->validated('administrative_unit_id'),
            'population_count' => $request->validated('population_count'),
            'sort_order' => $request->validated('sort_order'),
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'demographic_breakdowns',
            entityId: $breakdown->id,
            summary: "Memperbarui rincian statistik {$breakdown->category_name} pada {$snapshot->periodLabel()}",
            oldValues: $oldValues,
            newValues: [
                'dimension' => $breakdown->dimension->value,
                'category_name' => $breakdown->category_name,
                'population_count' => $breakdown->population_count,
                'sort_order' => $breakdown->sort_order,
            ],
        );

        return redirect()
            ->route('admin.statistik.edit', $snapshot)
            ->with('success', "Rincian '{$breakdown->category_name}' berhasil diperbarui.");
    }

    public function destroyBreakdown(DemographicSnapshot $snapshot, DemographicBreakdown $breakdown): RedirectResponse
    {
        if ($breakdown->snapshot_id !== $snapshot->id) {
            abort(404);
        }

        $this->ensureCanMutateBreakdowns($snapshot);

        $label = $breakdown->category_name;
        $id = $breakdown->id;
        $breakdown->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'demographic_breakdowns',
            entityId: $id,
            summary: "Menghapus rincian statistik {$label}",
        );

        return redirect()
            ->route('admin.statistik.edit', $snapshot)
            ->with('success', 'Rincian statistik berhasil dihapus.');
    }

    private function hasSmallCells(DemographicSnapshot $snapshot): bool
    {
        $threshold = max(2, (int) config('desa.statistics.small_cell_threshold', 5));

        return $snapshot->breakdowns()->where('population_count', '<', $threshold)->exists();
    }

    private function ensureCanMutateBreakdowns(DemographicSnapshot $snapshot): void
    {
        /** @var AdminUser|null $actor */
        $actor = Auth::guard('admin')->user();
        if ($snapshot->status === ContentStatus::Published && (! $actor || ! $actor->can('statistics.publish'))) {
            abort(403, 'Rincian statistik pada snapshot yang sudah terbit hanya dapat diubah oleh Editor atau Super Admin.');
        }
    }
}
