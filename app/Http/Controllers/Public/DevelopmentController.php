<?php

namespace App\Http\Controllers\Public;

use App\Enums\AdministrativeUnitType;
use App\Enums\VillageWorkStatus;
use App\Http\Controllers\Controller;
use App\Models\AdministrativeUnit;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\NewsPost;
use App\Models\PublicDocument;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use App\Models\VillageWork;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DevelopmentController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(SiteSetting::isEnabled('module_development_enabled', false), 404);

        $profile = VillageProfile::current();

        $vision = VillageVision::query()
            ->where('is_current', true)
            ->with(['missions' => fn ($q) => $q->orderBy('sort_order')])
            ->first();

        $developmentNews = NewsPost::published()
            ->with(['category', 'thumbnailMedia'])
            ->whereHas('category', fn ($q) => $q->where('slug', 'pembangunan-desa'))
            ->latest('published_at')
            ->limit(6)
            ->get();

        $planningDocuments = PublicDocument::publishedPublic()
            ->with(['category', 'mediaAsset'])
            ->whereHas('category', fn ($q) => $q->whereIn('slug', [
                'perencanaan-desa',
                'laporan-publik',
                'peraturan-desa',
            ]))
            ->orderByDesc('document_year')
            ->latest('published_at')
            ->limit(6)
            ->get();

        $upcomingEvents = Event::published()
            ->whereIn('event_status', ['upcoming', 'ongoing'])
            ->orderBy('starts_at')
            ->limit(4)
            ->get();

        $galleryAlbums = GalleryAlbum::published()
            ->with(['coverMedia', 'items' => fn ($q) => $q->with('mediaAsset')->limit(1)])
            ->orderByDesc('event_date')
            ->latest('published_at')
            ->limit(4)
            ->get();

        $featuredWorks = VillageWork::published()
            ->with(['administrativeUnit', 'afterMedia', 'beforeMedia'])
            ->orderByDesc('fiscal_year')
            ->orderByDesc('physical_progress_pct')
            ->limit(3)
            ->get();

        return view('pages.pembangunan.index', compact(
            'profile',
            'vision',
            'developmentNews',
            'planningDocuments',
            'upcomingEvents',
            'galleryAlbums',
            'featuredWorks',
        ));
    }

    public function realisasi(Request $request): View
    {
        abort_unless(SiteSetting::isEnabled('module_development_enabled', false), 404);

        $year = trim((string) $request->query('tahun', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $dusunCode = trim((string) $request->query('dusun', ''));

        $baseQuery = VillageWork::published();

        $years = (clone $baseQuery)
            ->distinct()
            ->orderByDesc('fiscal_year')
            ->pluck('fiscal_year');

        $filteredQuery = VillageWork::published()
            ->with(['administrativeUnit', 'budgetReport', 'beforeMedia', 'afterMedia'])
            ->when(ctype_digit($year), fn ($q) => $q->where('fiscal_year', (int) $year))
            ->when($statusFilter !== '' && VillageWorkStatus::tryFrom($statusFilter), fn ($q) => $q->where('work_status', $statusFilter))
            ->when($dusunCode !== '', fn ($q) => $q->whereHas('administrativeUnit', fn ($u) => $u->where('unit_code', $dusunCode)));

        $allMatching = (clone $filteredQuery)->get(['id', 'budget_amount', 'realized_amount', 'physical_progress_pct', 'work_status']);

        $summary = [
            'total_works' => $allMatching->count(),
            'completed_works' => $allMatching->filter(fn (VillageWork $w) => $w->work_status === VillageWorkStatus::Completed)->count(),
            'total_budget' => (int) $allMatching->sum('budget_amount'),
            'total_realized' => (int) $allMatching->sum('realized_amount'),
            'avg_progress_pct' => $allMatching->isNotEmpty()
                ? (int) round($allMatching->avg('physical_progress_pct'))
                : 0,
        ];

        $works = $filteredQuery
            ->orderByDesc('fiscal_year')
            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        $dusuns = AdministrativeUnit::query()
            ->where('unit_type', AdministrativeUnitType::Dusun->value)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $statuses = VillageWorkStatus::cases();

        return view('pages.pembangunan.realisasi', compact(
            'works',
            'summary',
            'years',
            'dusuns',
            'statuses',
            'year',
            'statusFilter',
            'dusunCode',
        ));
    }

    public function showWork(string $slug): View
    {
        abort_unless(SiteSetting::isEnabled('module_development_enabled', false), 404);

        $work = VillageWork::published()
            ->with([
                'budgetReport',
                'administrativeUnit',
                'beforeMedia',
                'afterMedia',
                'updates.photoMedia',
                'updates.recorder',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.pembangunan.realisasi-detail', compact('work'));
    }
}
