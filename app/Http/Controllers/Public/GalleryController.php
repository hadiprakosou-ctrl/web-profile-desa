<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\VillageVideo;
use App\Support\PublicPageCache;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('kategori', ''));
        $year = trim((string) $request->query('tahun', ''));
        $page = max(1, (int) $request->query('page', 1));
        $version = PublicPageCache::homeVersion();

        if ($category === '' && ! ctype_digit($year) && $page === 1) {
            $albums = $this->cachedDefaultAlbumsPage($request, $version);
        } else {
            $albums = GalleryAlbum::published()
                ->with(['coverMedia', 'items' => fn ($q) => $q->with('mediaAsset')->limit(1)])
                ->withCount('items')
                ->when($category !== '', fn ($q) => $q->where('category', $category))
                ->when(ctype_digit($year), fn ($q) => $q->whereYear('event_date', (int) $year))
                ->orderByDesc('event_date')
                ->latest('published_at')
                ->paginate(9)
                ->withQueryString();
        }

        ['categories' => $categories, 'years' => $years] = Cache::remember(
            "galeri.facets.v{$version}",
            now()->addMinutes(10),
            function (): array {
                $categories = GalleryAlbum::published()
                    ->whereNotNull('category')
                    ->where('category', '!=', '')
                    ->distinct()
                    ->orderBy('category')
                    ->pluck('category')
                    ->all();

                $years = GalleryAlbum::published()
                    ->whereNotNull('event_date')
                    ->pluck('event_date')
                    ->map(fn ($date) => $date->format('Y'))
                    ->unique()
                    ->sortDesc()
                    ->values()
                    ->all();

                return [
                    'categories' => $categories,
                    'years' => $years,
                ];
            }
        );

        $categories = collect($categories);
        $years = collect($years);

        return view('pages.galeri.index', compact('albums', 'categories', 'years', 'category', 'year'));
    }

    private function cachedDefaultAlbumsPage(Request $request, int $version): LengthAwarePaginator
    {
        /** @var array{total: int, items: list<array<string, mixed>>} $raw */
        $raw = Cache::remember("galeri.index.p1.v{$version}", now()->addMinutes(5), function (): array {
            $paginator = GalleryAlbum::published()
                ->with(['coverMedia', 'items' => fn ($q) => $q->with('mediaAsset')->limit(1)])
                ->withCount('items')
                ->orderByDesc('event_date')
                ->latest('published_at')
                ->paginate(9);

            return [
                'total' => $paginator->total(),
                'items' => $paginator->getCollection()->map(fn (GalleryAlbum $album): array => [
                    'attributes' => $album->getAttributes(),
                    'coverMedia' => $album->coverMedia?->getAttributes(),
                    'items' => $album->items->map(fn (GalleryItem $item): array => [
                        'attributes' => $item->getAttributes(),
                        'mediaAsset' => $item->mediaAsset?->getAttributes(),
                    ])->all(),
                ])->all(),
            ];
        });

        $collection = PublicPageCache::hydrateCollection(
            GalleryAlbum::class,
            $raw['items'] ?? [],
            function (GalleryAlbum $model, array $row): void {
                $model->setRelation('coverMedia', PublicPageCache::hydrateModel(MediaAsset::class, $row['coverMedia'] ?? null));
                $items = PublicPageCache::hydrateCollection(
                    GalleryItem::class,
                    $row['items'] ?? [],
                    fn (GalleryItem $item, array $itemRow) => $item->setRelation(
                        'mediaAsset',
                        PublicPageCache::hydrateModel(MediaAsset::class, $itemRow['mediaAsset'] ?? null)
                    )
                );
                $model->setRelation('items', $items);
            }
        );

        return new LengthAwarePaginator(
            $collection,
            (int) ($raw['total'] ?? 0),
            9,
            1,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    public function show(string $slug): View
    {
        $album = GalleryAlbum::published()
            ->with(['coverMedia', 'items.mediaAsset'])
            ->where('slug', $slug)
            ->firstOrFail();

        $lightboxItems = $album->items
            ->map(fn ($item) => [
                'url' => $item->mediaAsset?->publicUrl(),
                'alt' => $item->alt_text,
                'caption' => $item->caption,
                'credit' => $item->photographer_credit,
            ])
            ->filter(fn ($i) => ! empty($i['url']))
            ->values();

        return view('pages.galeri.album-detail', compact('album', 'lightboxItems'));
    }

    public function videos(): View
    {
        $featuredVideo = VillageVideo::published()
            ->with('thumbnailMedia')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->first();

        $videos = VillageVideo::published()
            ->with('thumbnailMedia')
            ->when($featuredVideo, fn ($q) => $q->where('id', '!=', $featuredVideo->id))
            ->latest('published_at')
            ->paginate(9);

        return view('pages.galeri.video', compact('featuredVideo', 'videos'));
    }
}
