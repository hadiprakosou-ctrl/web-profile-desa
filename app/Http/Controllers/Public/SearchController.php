<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\Event;
use App\Models\NewsPost;
use App\Models\PpidInformationItem;
use App\Models\PublicDocument;
use App\Models\PublicServiceGuide;
use App\Models\SiteSetting;
use App\Models\VillagePotential;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        if (! SiteSetting::isEnabled('module_search_enabled', true)) {
            abort(404);
        }

        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $searchableText = trim(str_replace(['%', '_', '\\'], '', $q));
        $results = [
            'news' => collect(),
            'announcements' => collect(),
            'events' => collect(),
            'businesses' => collect(),
            'products' => collect(),
            'potentials' => collect(),
            'documents' => collect(),
            'guides' => collect(),
            'ppid' => collect(),
        ];

        $totalResults = 0;

        if ($q !== '' && mb_strlen($searchableText) >= 2) {
            $like = '%'.$searchableText.'%';

            $results['news'] = NewsPost::published()
                ->with('category')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('excerpt', 'like', $like))
                ->latest('published_at')
                ->limit(10)
                ->get();

            $results['announcements'] = Announcement::activePublic()
                ->where('title', 'like', $like)
                ->latest('starts_at')
                ->limit(8)
                ->get();

            $results['events'] = Event::published()
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('location', 'like', $like))
                ->orderByDesc('starts_at')
                ->limit(8)
                ->get();

            $results['businesses'] = BusinessProfile::publishedPublic()
                ->with(['category', 'administrativeUnit'])
                ->where(fn ($sub) => $sub->where('business_name', 'like', $like)->orWhere('description', 'like', $like))
                ->limit(8)
                ->get();

            $results['products'] = BusinessProduct::published()
                ->whereHas('business', fn ($q) => $q->publishedPublic())
                ->with('business')
                ->where(fn ($sub) => $sub->where('product_name', 'like', $like)->orWhere('description', 'like', $like))
                ->limit(8)
                ->get();

            $results['potentials'] = VillagePotential::published()
                ->with('category')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('location', 'like', $like))
                ->limit(8)
                ->get();

            $results['documents'] = PublicDocument::publishedPublic()
                ->with('category')
                ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('document_number', 'like', $like))
                ->orderByDesc('document_year')
                ->limit(8)
                ->get();

            if (SiteSetting::isEnabled('module_service_guide_enabled', false)) {
                $results['guides'] = PublicServiceGuide::published()
                    ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('summary', 'like', $like))
                    ->orderBy('sort_order')
                    ->limit(8)
                    ->get();

                $results['ppid'] = PpidInformationItem::published()
                    ->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('summary', 'like', $like))
                    ->orderByDesc('published_year')
                    ->limit(8)
                    ->get();
            }

            $totalResults = collect($results)->sum->count();
        }

        return view('pages.pencarian', compact('q', 'results', 'totalResults'));
    }
}
