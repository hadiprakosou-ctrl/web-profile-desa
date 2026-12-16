<?php

namespace App\Http\Controllers\Public;

use App\Enums\PpidClassification;
use App\Enums\ServiceGuideCategory;
use App\Http\Controllers\Controller;
use App\Models\PpidInformationItem;
use App\Models\PublicServiceGuide;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceAndPpidController extends Controller
{
    public function guides(Request $request): View
    {
        abort_unless(SiteSetting::isEnabled('module_service_guide_enabled', false), 404);

        [$search, $searchableText] = $this->normalizeSearchQuery($request);
        $categoryFilter = trim((string) $request->query('kategori', ''));

        $guides = PublicServiceGuide::published()
            ->with(['formDocument.mediaAsset'])
            ->when($searchableText !== '', function ($q) use ($searchableText): void {
                $q->where(function ($sub) use ($searchableText): void {
                    $sub->where('title', 'like', '%'.$searchableText.'%')
                        ->orWhere('summary', 'like', '%'.$searchableText.'%');
                });
            })
            ->when($categoryFilter !== '' && ServiceGuideCategory::tryFrom($categoryFilter), fn ($q) => $q->where('category', $categoryFilter))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $categories = ServiceGuideCategory::cases();
        $profile = VillageProfile::current();

        return view('pages.layanan.index', compact(
            'guides',
            'categories',
            'search',
            'categoryFilter',
            'profile',
        ));
    }

    public function showGuide(string $slug): View
    {
        abort_unless(SiteSetting::isEnabled('module_service_guide_enabled', false), 404);

        $guide = PublicServiceGuide::published()
            ->with(['formDocument.category', 'formDocument.mediaAsset'])
            ->where('slug', $slug)
            ->firstOrFail();

        $profile = VillageProfile::current();

        $otherGuides = PublicServiceGuide::published()
            ->where('id', '!=', $guide->id)
            ->orderBy('sort_order')
            ->limit(4)
            ->get(['id', 'title', 'slug', 'estimated_duration', 'fee_note']);

        return view('pages.layanan.detail', compact('guide', 'profile', 'otherGuides'));
    }

    public function ppid(Request $request): View
    {
        abort_unless(SiteSetting::isEnabled('module_service_guide_enabled', false), 404);

        $classificationFilter = trim((string) $request->query('klasifikasi', ''));

        $items = PpidInformationItem::published()
            ->with(['document.category', 'document.mediaAsset'])
            ->when($classificationFilter !== '' && PpidClassification::tryFrom($classificationFilter), fn ($q) => $q->where('classification', $classificationFilter))
            ->orderByDesc('published_year')
            ->orderBy('title')
            ->get();

        $classifications = PpidClassification::cases();
        $profile = VillageProfile::current();

        return view('pages.layanan.ppid', compact(
            'items',
            'classifications',
            'classificationFilter',
            'profile',
        ));
    }
}
