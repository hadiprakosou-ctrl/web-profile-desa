<?php

namespace App\Http\Controllers\Public;

use App\Enums\BudgetSection;
use App\Http\Controllers\Controller;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Models\SiteSetting;
use App\Support\PublicPageCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BudgetTransparencyController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SiteSetting::isEnabled('module_apbdes_enabled', false), 404);

        $version = PublicPageCache::budgetVersion();
        $requestedYear = $request->integer('tahun');
        $yearKey = $requestedYear > 0 ? (string) $requestedYear : 'latest';

        /** @var array<string, mixed> $payload */
        $payload = Cache::remember("budget.public.v{$version}.{$yearKey}", now()->addMinutes(15), function () use ($requestedYear): array {
            $reports = BudgetReport::published()
                ->select(['id', 'fiscal_year', 'title', 'source_note', 'realization_cutoff_date', 'notes', 'status', 'published_at'])
                ->orderByDesc('fiscal_year')
                ->get();

            $selectedReport = $requestedYear > 0
                ? $reports->firstWhere('fiscal_year', $requestedYear)
                : $reports->first();

            if (! $selectedReport && $reports->isNotEmpty()) {
                $selectedReport = $reports->first();
            }

            $selectedReport?->load(['entries' => fn ($q) => $q->orderBy('section')->orderBy('sort_order')->orderBy('id')]);

            $metricsPayload = null;
            if ($selectedReport) {
                $grouped = $selectedReport->entries->groupBy(fn (BudgetEntry $entry): string => $entry->section->value);

                $revenueEntries = ($grouped->get(BudgetSection::Revenue->value) ?? collect())->values();
                $expenditureEntries = ($grouped->get(BudgetSection::Expenditure->value) ?? collect())->values();
                $financingEntries = ($grouped->get(BudgetSection::Financing->value) ?? collect())->values();

                $revenueTotalBudget = (int) $revenueEntries->sum('budget_amount');
                $revenueTotalRealized = (int) $revenueEntries->sum('realized_amount');
                $expenditureTotalBudget = (int) $expenditureEntries->sum('budget_amount');
                $expenditureTotalRealized = (int) $expenditureEntries->sum('realized_amount');
                $financingTotalBudget = (int) $financingEntries->sum('budget_amount');
                $financingTotalRealized = (int) $financingEntries->sum('realized_amount');

                $palette = ['#0F2F48', '#185480', '#4699CB', '#80B5D6', '#1D74B7', '#102F4B'];

                $revenueItems = $revenueEntries->map(function (BudgetEntry $entry, int $idx) use ($revenueTotalBudget, $palette): array {
                    return [
                        'name' => $entry->category_name,
                        'budget_amount' => $entry->budget_amount,
                        'realized_amount' => $entry->realized_amount,
                        'share_pct' => BudgetReport::percentageOf($entry->budget_amount, $revenueTotalBudget),
                        'realization_pct' => $entry->realizationPercentage(),
                        'color' => $palette[$idx % count($palette)],
                    ];
                })->all();

                $maxExpenditureBudget = max(1, (int) $expenditureEntries->max('budget_amount'));
                $expenditureItems = $expenditureEntries->map(function (BudgetEntry $entry) use ($maxExpenditureBudget, $expenditureTotalBudget): array {
                    return [
                        'name' => $entry->category_name,
                        'budget_amount' => $entry->budget_amount,
                        'realized_amount' => $entry->realized_amount,
                        'share_pct' => BudgetReport::percentageOf($entry->budget_amount, $expenditureTotalBudget),
                        'realization_pct' => $entry->realizationPercentage(),
                        'bar_width_pct' => min(100, BudgetReport::percentageOf($entry->budget_amount, $maxExpenditureBudget)),
                    ];
                })->all();

                $metricsPayload = [
                    'revenue_budget' => $revenueTotalBudget,
                    'revenue_realized' => $revenueTotalRealized,
                    'revenue_pct' => BudgetReport::percentageOf($revenueTotalRealized, $revenueTotalBudget),
                    'expenditure_budget' => $expenditureTotalBudget,
                    'expenditure_realized' => $expenditureTotalRealized,
                    'expenditure_pct' => BudgetReport::percentageOf($expenditureTotalRealized, $expenditureTotalBudget),
                    'surplus_budget' => $revenueTotalBudget - $expenditureTotalBudget,
                    'surplus_realized' => $revenueTotalRealized - $expenditureTotalRealized,
                    'financing_budget' => $financingTotalBudget,
                    'financing_realized' => $financingTotalRealized,
                    'financing_pct' => BudgetReport::percentageOf($financingTotalRealized, $financingTotalBudget),
                    'revenue_items' => $revenueItems,
                    'expenditure_items' => $expenditureItems,
                    'financing_items' => $financingEntries->map(fn (BudgetEntry $e): array => $e->getAttributes())->all(),
                ];
            }

            return [
                'reports' => $reports->map(fn (BudgetReport $r): array => [
                    'id' => $r->id,
                    'fiscal_year' => $r->fiscal_year,
                ])->all(),
                'selectedReport' => $selectedReport?->getAttributes(),
                'metrics' => $metricsPayload,
            ];
        });

        $reports = PublicPageCache::hydrateCollection(BudgetReport::class, $payload['reports'] ?? []);
        $selectedReport = PublicPageCache::hydrateModel(BudgetReport::class, $payload['selectedReport'] ?? null);

        $metrics = $payload['metrics'] ?? null;
        if (is_array($metrics)) {
            $metrics['revenue_items'] = collect($metrics['revenue_items'] ?? []);
            $metrics['expenditure_items'] = collect($metrics['expenditure_items'] ?? []);
            $metrics['financing_items'] = PublicPageCache::hydrateCollection(BudgetEntry::class, $metrics['financing_items'] ?? []);
        }

        return view('pages.pembangunan.anggaran', compact('reports', 'selectedReport', 'metrics'));
    }
}
