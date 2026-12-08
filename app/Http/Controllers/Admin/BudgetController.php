<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveBudgetEntryRequest;
use App\Http\Requests\Admin\SaveBudgetReportRequest;
use App\Models\AdminUser;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $reports = BudgetReport::query()
            ->withCount('entries')
            ->with(['creator', 'reviewer', 'entries'])
            ->orderByDesc('fiscal_year')
            ->paginate(12);

        return view('admin.anggaran.index', compact('reports'));
    }

    public function create(): View
    {
        $budget = new BudgetReport([
            'fiscal_year' => (int) date('Y'),
            'status' => ContentStatus::Draft,
        ]);

        return view('admin.anggaran.form', compact('budget'));
    }

    public function store(SaveBudgetReportRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'budgets.publish'
        );

        $budget = BudgetReport::query()->create([
            'fiscal_year' => $request->validated('fiscal_year'),
            'title' => $request->validated('title'),
            'source_note' => $request->validated('source_note'),
            'realization_cutoff_date' => $request->validated('realization_cutoff_date'),
            'notes' => $request->validated('notes'),
            'status' => $targetStatus->value,
            'created_by' => $actor->id,
            'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
            'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
            'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'budget_reports',
            entityId: $budget->id,
            summary: "Membuat laporan APBDes TA {$budget->fiscal_year} ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.anggaran.edit', $budget)
            ->with('success', 'Laporan APBDes berhasil dibuat. Silakan tambahkan rincian sumber pendapatan, belanja, dan pembiayaan di bawah.');
    }

    public function edit(BudgetReport $budget): View
    {
        $budget->load(['entries' => fn ($q) => $q->orderBy('section')->orderBy('sort_order')->orderBy('id')]);

        return view('admin.anggaran.form', compact('budget'));
    }

    public function update(SaveBudgetReportRequest $request, BudgetReport $budget): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $budget->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'budgets.publish'
        );

        $data = [
            'fiscal_year' => $request->validated('fiscal_year'),
            'title' => $request->validated('title'),
            'source_note' => $request->validated('source_note'),
            'realization_cutoff_date' => $request->validated('realization_cutoff_date'),
            'notes' => $request->validated('notes'),
            'status' => $targetStatus->value,
            'rejection_note' => $targetStatus === ContentStatus::Rejected ? $budget->rejection_note : null,
        ];

        if ($targetStatus === ContentStatus::Published) {
            $data['reviewed_by'] = $actor->id;
            $data['reviewed_at'] = now();
            $data['published_at'] = $budget->published_at ?? now();
        }

        $budget->update($data);

        $this->audit->record(
            action: 'update',
            entityType: 'budget_reports',
            entityId: $budget->id,
            summary: "Memperbarui laporan APBDes TA {$budget->fiscal_year}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $targetStatus->value],
        );

        return redirect()
            ->route('admin.anggaran.edit', $budget)
            ->with('success', 'Laporan APBDes berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, BudgetReport $budget): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $budget->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'budgets.review',
            'budgets.publish'
        );

        $budget->update([
            'status' => $nextStatus->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
            'published_at' => $nextStatus === ContentStatus::Published ? ($budget->published_at ?? now()) : $budget->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'budget_reports',
            entityId: $budget->id,
            summary: "Review laporan APBDes TA {$budget->fiscal_year} ({$nextStatus->label()})",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus->value],
        );

        return redirect()
            ->route('admin.anggaran.index')
            ->with('success', "Status laporan APBDes diperbarui menjadi {$nextStatus->label()}.");
    }

    public function storeEntry(SaveBudgetEntryRequest $request, BudgetReport $budget): RedirectResponse
    {
        $this->ensureCanMutateEntries($budget);

        $entry = BudgetEntry::query()->updateOrCreate(
            [
                'budget_report_id' => $budget->id,
                'section' => $request->validated('section'),
                'category_name' => $request->validated('category_name'),
            ],
            [
                'budget_amount' => $request->validated('budget_amount'),
                'realized_amount' => $request->validated('realized_amount'),
                'sort_order' => $request->validated('sort_order'),
            ]
        );

        $this->audit->record(
            action: 'update',
            entityType: 'budget_entries',
            entityId: $entry->id,
            summary: "Menyimpan pos anggaran {$entry->category_name} (APBDes TA {$budget->fiscal_year})",
        );

        return redirect()
            ->route('admin.anggaran.edit', $budget)
            ->with('success', "Pos anggaran '{$entry->category_name}' berhasil disimpan.");
    }

    public function updateEntry(
        SaveBudgetEntryRequest $request,
        BudgetReport $budget,
        BudgetEntry $entry,
    ): RedirectResponse {
        if ($entry->budget_report_id !== $budget->id) {
            abort(404);
        }

        $this->ensureCanMutateEntries($budget);

        $oldValues = [
            'category_name' => $entry->category_name,
            'budget_amount' => $entry->budget_amount,
            'realized_amount' => $entry->realized_amount,
        ];

        $entry->update([
            'section' => $request->validated('section'),
            'category_name' => $request->validated('category_name'),
            'budget_amount' => $request->validated('budget_amount'),
            'realized_amount' => $request->validated('realized_amount'),
            'sort_order' => $request->validated('sort_order'),
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'budget_entries',
            entityId: $entry->id,
            summary: "Memperbarui pos anggaran {$entry->category_name} (APBDes TA {$budget->fiscal_year})",
            oldValues: $oldValues,
            newValues: [
                'category_name' => $entry->category_name,
                'budget_amount' => $entry->budget_amount,
                'realized_amount' => $entry->realized_amount,
            ],
        );

        return redirect()
            ->route('admin.anggaran.edit', $budget)
            ->with('success', "Pos anggaran '{$entry->category_name}' berhasil diperbarui.");
    }

    public function destroyEntry(BudgetReport $budget, BudgetEntry $entry): RedirectResponse
    {
        if ($entry->budget_report_id !== $budget->id) {
            abort(404);
        }

        $this->ensureCanMutateEntries($budget);

        $label = $entry->category_name;
        $id = $entry->id;
        $entry->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'budget_entries',
            entityId: $id,
            summary: "Menghapus pos anggaran {$label} (APBDes TA {$budget->fiscal_year})",
        );

        return redirect()
            ->route('admin.anggaran.edit', $budget)
            ->with('success', "Pos anggaran '{$label}' berhasil dihapus.");
    }

    private function ensureCanMutateEntries(BudgetReport $budget): void
    {
        /** @var AdminUser|null $actor */
        $actor = Auth::guard('admin')->user();
        if ($budget->status === ContentStatus::Published && (! $actor || ! $actor->can('budgets.publish'))) {
            abort(403, 'Pos anggaran pada laporan APBDes yang sudah terbit hanya dapat diubah oleh Editor atau Super Admin.');
        }
    }
}
