<?php

namespace App\Http\Controllers\Public;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\AdministrativeUnit;
use App\Models\DemographicSnapshot;
use App\Models\OrganizationalPosition;
use App\Models\SiteSetting;
use App\Models\VillageBoundary;
use App\Models\VillageHistory;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function sejarah(): View
    {
        $history = VillageHistory::query()
            ->where('status', ContentStatus::Published->value)
            ->with([
                'coverMedia',
                'milestones' => fn ($q) => $q->where('status', ContentStatus::Published->value)->with('mediaAsset'),
            ])
            ->latest('updated_at')
            ->first();

        return view('pages.profil.sejarah', compact('history'));
    }

    public function geografisDemografis(): View
    {
        $profile = VillageProfile::current();
        $boundaries = VillageBoundary::query()
            ->orderByRaw("CASE direction WHEN 'north' THEN 1 WHEN 'south' THEN 2 WHEN 'east' THEN 3 WHEN 'west' THEN 4 ELSE 5 END")
            ->get();

        $unitCounts = [
            'dusun' => AdministrativeUnit::where('unit_type', AdministrativeUnitType::Dusun->value)->where('is_active', true)->count(),
            'rw' => AdministrativeUnit::where('unit_type', AdministrativeUnitType::Rw->value)->where('is_active', true)->count(),
            'rt' => AdministrativeUnit::where('unit_type', AdministrativeUnitType::Rt->value)->where('is_active', true)->count(),
        ];

        $latestSnapshot = DemographicSnapshot::published()
            ->orderByDesc('period_year')
            ->orderByDesc('period_date')
            ->first();

        return view('pages.profil.geografis-demografis', compact('profile', 'boundaries', 'unitCounts', 'latestSnapshot'));
    }

    public function visiMisi(): View
    {
        $vision = VillageVision::query()
            ->where('status', ContentStatus::Published->value)
            ->with(['missions' => fn ($q) => $q->where('status', ContentStatus::Published->value)])
            ->orderByDesc('is_current')
            ->latest('period_end')
            ->first();

        $archivedVisions = VillageVision::query()
            ->where('status', ContentStatus::Archived->value)
            ->orderByDesc('period_end')
            ->get();

        return view('pages.profil.visi-misi', compact('vision', 'archivedVisions'));
    }

    public function pemerintahan(): View
    {
        $officials = VillageOfficial::query()
            ->where('status', ContentStatus::Published->value)
            ->where('is_active', true)
            ->with(['position', 'photoMedia'])
            ->orderBy('display_order')
            ->get();

        $headOfficial = $officials->first(function (VillageOfficial $official): bool {
            $code = strtoupper((string) ($official->position?->position_code ?? ''));
            $name = strtolower((string) ($official->position?->position_name ?? ''));

            return $code === 'KADES' || str_contains($name, 'kepala desa');
        });

        $otherOfficials = $headOfficial
            ? $officials->where('id', '!=', $headOfficial->id)->values()
            : $officials;

        $positions = OrganizationalPosition::query()
            ->where('is_active', true)
            ->with(['officials' => fn ($q) => $q->where('status', ContentStatus::Published->value)->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return view('pages.profil.pemerintahan', compact('headOfficial', 'otherOfficials', 'positions'));
    }

    public function wilayah(): View
    {
        $dusuns = AdministrativeUnit::query()
            ->where('unit_type', AdministrativeUnitType::Dusun->value)
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->with(['children' => fn ($rt) => $rt->where('is_active', true)])])
            ->orderBy('sort_order')
            ->get();

        $flatUnits = AdministrativeUnit::query()
            ->where('is_active', true)
            ->with('parent')
            ->orderByRaw("CASE unit_type WHEN 'DUSUN' THEN 1 WHEN 'RW' THEN 2 WHEN 'RT' THEN 3 ELSE 4 END")
            ->orderBy('sort_order')
            ->get();

        return view('pages.profil.wilayah', compact('dusuns', 'flatUnits'));
    }

    public function peta(): View
    {
        $profile = VillageProfile::current();
        $boundaries = VillageBoundary::query()
            ->orderByRaw("CASE direction WHEN 'north' THEN 1 WHEN 'south' THEN 2 WHEN 'east' THEN 3 WHEN 'west' THEN 4 ELSE 5 END")
            ->get();
        $mapEnabled = SiteSetting::isEnabled('module_map_enabled', true);

        return view('pages.profil.peta', compact('profile', 'boundaries', 'mapEnabled'));
    }
}
