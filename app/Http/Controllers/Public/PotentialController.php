<?php

namespace App\Http\Controllers\Public;

use App\Enums\AdministrativeUnitType;
use App\Http\Controllers\Controller;
use App\Models\AdministrativeUnit;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\PotentialCategory;
use App\Models\VillagePotential;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PotentialController extends Controller
{
    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('kategori', ''));

        $categories = PotentialCategory::query()
            ->where('is_active', true)
            ->withCount(['potentials' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        $potentials = VillagePotential::published()
            ->with(['category', 'administrativeUnit', 'coverMedia'])
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($cat) => $cat->where('slug', $categorySlug)))
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $featuredProducts = BusinessProduct::published()
            ->where('is_featured', true)
            ->whereHas('business', fn ($q) => $q->publishedPublic())
            ->with(['business.administrativeUnit', 'mediaAsset'])
            ->latest()
            ->limit(6)
            ->get();

        return view('pages.potensi.index', compact(
            'categories',
            'potentials',
            'featuredProducts',
            'categorySlug',
        ));
    }

    public function umkmIndex(Request $request): View
    {
        [$search, $searchableText] = $this->normalizeSearchQuery($request);
        $categorySlug = trim((string) $request->query('kategori', ''));
        $dusunCode = trim((string) $request->query('dusun', ''));

        $categories = BusinessCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $dusuns = AdministrativeUnit::query()
            ->where('unit_type', AdministrativeUnitType::Dusun->value)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $businesses = BusinessProfile::publishedPublic()
            ->with(['category', 'administrativeUnit', 'coverMedia'])
            ->withCount(['products' => fn ($q) => $q->published()])
            ->when($searchableText !== '', function ($q) use ($searchableText): void {
                $q->where(function ($sub) use ($searchableText): void {
                    $sub->where('business_name', 'like', '%'.$searchableText.'%')
                        ->orWhere('description', 'like', '%'.$searchableText.'%');
                });
            })
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($dusunCode !== '', fn ($q) => $q->whereHas('administrativeUnit', fn ($u) => $u->where('unit_code', $dusunCode)))
            ->orderByDesc('is_featured')
            ->orderBy('business_name')
            ->paginate(9)
            ->withQueryString();

        return view('pages.potensi.umkm-index', compact(
            'businesses',
            'categories',
            'dusuns',
            'search',
            'categorySlug',
            'dusunCode',
        ));
    }

    public function umkmShow(string $slug): View
    {
        $business = BusinessProfile::publishedPublic()
            ->with([
                'category',
                'administrativeUnit',
                'coverMedia',
                'products' => fn ($q) => $q->published()->with('mediaAsset')->orderByDesc('is_featured'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.potensi.umkm-detail', compact('business'));
    }

    public function productShow(string $slug): View
    {
        $product = BusinessProduct::published()
            ->whereHas('business', fn ($q) => $q->publishedPublic())
            ->with(['business.category', 'business.administrativeUnit', 'mediaAsset'])
            ->where('slug', $slug)
            ->firstOrFail();

        $business = $product->business;

        $relatedProducts = BusinessProduct::published()
            ->where('business_id', $business->id)
            ->where('id', '!=', $product->id)
            ->with('mediaAsset')
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return view('pages.potensi.produk-detail', compact('product', 'business', 'relatedProducts'));
    }
}
