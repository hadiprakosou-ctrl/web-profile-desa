<?php

namespace App\Http\Controllers\Public;

use App\Enums\DemographicDimension;
use App\Http\Controllers\Controller;
use App\Models\DemographicSnapshot;
use App\Services\PublicStatisticsDisclosureService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function index(Request $request, PublicStatisticsDisclosureService $disclosureService): View
    {
        $snapshots = DemographicSnapshot::published()
            ->orderByDesc('period_year')
            ->orderByDesc('period_date')
            ->get();

        $selectedParam = trim((string) $request->query('periode', ''));
        $selectedSnapshot = null;

        if ($selectedParam !== '' && str_contains($selectedParam, '-')) {
            [$year, $key] = explode('-', $selectedParam, 2);
            $selectedSnapshot = $snapshots->first(
                fn (DemographicSnapshot $s) => (string) $s->period_year === $year && $s->period_key === $key
            );
        }

        $selectedSnapshot ??= $snapshots->first();

        $breakdownsByDimension = [];
        $suppressedDimensions = [];
        if ($selectedSnapshot) {
            $selectedSnapshot->load(['breakdowns' => fn ($q) => $q->orderBy('sort_order')]);

            foreach (DemographicDimension::cases() as $dimension) {
                $rawRows = $selectedSnapshot->breakdowns
                    ->where('dimension', $dimension)
                    ->values();
                $disclosure = $disclosureService->disclose($rawRows);
                $breakdownsByDimension[$dimension->value] = $disclosure['rows'];
                $suppressedDimensions[$dimension->value] = $disclosure['suppressed'];
            }
        }

        return view('pages.statistik.index', compact(
            'snapshots',
            'selectedSnapshot',
            'breakdownsByDimension',
            'suppressedDimensions',
        ));
    }
}
