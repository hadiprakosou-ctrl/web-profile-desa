<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AdministrativeUnit;
use App\Models\Announcement;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicSnapshot;
use App\Models\DocumentCategory;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\PotentialCategory;
use App\Models\PublicDocument;
use App\Models\VillageBoundary;
use App\Models\VillageGreeting;
use App\Models\VillageMission;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use App\Support\PublicPageCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $version = PublicPageCache::homeVersion();
        $profile = VillageProfile::current();
        $feedData = $this->cachedHomeFeed($version);
        $staticData = $this->cachedHomeStaticSections($version);

        return view('pages.home', [
            'profile' => $profile,
            'greeting' => $feedData['greeting'],
            'boundaries' => $staticData['boundaries'],
            'latestSnapshot' => $staticData['latestSnapshot'],
            'regionCounts' => $staticData['regionCounts'],
            'featuredNews' => $feedData['featuredNews'],
            'recentNews' => $feedData['recentNews'],
            'announcements' => $feedData['announcements'],
            'upcomingEvents' => $feedData['upcomingEvents'],
            'featuredBusinesses' => $staticData['featuredBusinesses'],
            'featuredProducts' => $staticData['featuredProducts'],
            'featuredPotentials' => $staticData['featuredPotentials'],
            'featuredDocuments' => $staticData['featuredDocuments'],
            'galleryAlbums' => $staticData['galleryAlbums'],
            'currentVision' => $staticData['currentVision'],
            'developmentNews' => $feedData['developmentNews'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cachedHomeFeed(int $version): array
    {
        /** @var array<string, mixed> $raw */
        $raw = Cache::remember("home.feed.v{$version}", now()->addMinutes(5), function (): array {
            $greeting = VillageGreeting::published()
                ->with(['photoMedia'])
                ->latest('published_at')
                ->first();

            $featuredNews = NewsPost::published()
                ->select(['id', 'category_id', 'title', 'slug', 'excerpt', 'body', 'thumbnail_media_id', 'is_featured', 'published_at'])
                ->with(['category:id,name,slug', 'thumbnailMedia'])
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->first();

            $recentNews = NewsPost::published()
                ->select(['id', 'category_id', 'title', 'slug', 'excerpt', 'body', 'thumbnail_media_id', 'is_featured', 'published_at'])
                ->with(['category:id,name,slug', 'thumbnailMedia'])
                ->when($featuredNews, fn ($q) => $q->where('id', '!=', $featuredNews->id))
                ->latest('published_at')
                ->limit(4)
                ->get();

            $announcements = Announcement::activePublic()
                ->select(['id', 'title', 'slug', 'priority', 'starts_at', 'ends_at', 'created_at'])
                ->orderByRaw("CASE priority WHEN 'penting' THEN 1 ELSE 2 END")
                ->latest('starts_at')
                ->latest('created_at')
                ->limit(4)
                ->get();

            $upcomingEvents = Event::published()
                ->select(['id', 'title', 'slug', 'location', 'starts_at', 'event_status', 'publish_status'])
                ->whereIn('event_status', ['upcoming', 'ongoing'])
                ->orderBy('starts_at')
                ->limit(3)
                ->get();

            $developmentNews = NewsPost::published()
                ->select(['id', 'category_id', 'title', 'slug', 'excerpt', 'body', 'published_at'])
                ->with(['category:id,name,slug'])
                ->whereHas('category', fn ($q) => $q->where('slug', 'pembangunan-desa'))
                ->latest('published_at')
                ->limit(2)
                ->get();

            $serializePost = static fn (NewsPost $post): array => [
                'attributes' => $post->getAttributes(),
                'category' => $post->category?->getAttributes(),
                'thumbnailMedia' => $post->relationLoaded('thumbnailMedia') ? $post->thumbnailMedia?->getAttributes() : null,
            ];

            return [
                'greeting' => $greeting ? [
                    'attributes' => $greeting->getAttributes(),
                    'photoMedia' => $greeting->photoMedia?->getAttributes(),
                ] : null,
                'featuredNews' => $featuredNews ? $serializePost($featuredNews) : null,
                'recentNews' => $recentNews->map($serializePost)->all(),
                'announcements' => $announcements->map(fn (Announcement $a): array => $a->getAttributes())->all(),
                'upcomingEvents' => $upcomingEvents->map(fn (Event $e): array => $e->getAttributes())->all(),
                'developmentNews' => $developmentNews->map($serializePost)->all(),
            ];
        });

        $hydratePost = static function (NewsPost $post, array $row): void {
            $post->setRelation('category', PublicPageCache::hydrateModel(NewsCategory::class, $row['category'] ?? null));
            $post->setRelation('thumbnailMedia', PublicPageCache::hydrateModel(MediaAsset::class, $row['thumbnailMedia'] ?? null));
        };

        $greeting = isset($raw['greeting'])
            ? tap(
                PublicPageCache::hydrateModel(VillageGreeting::class, $raw['greeting']['attributes'] ?? null),
                fn (?VillageGreeting $g) => $g?->setRelation('photoMedia', PublicPageCache::hydrateModel(MediaAsset::class, $raw['greeting']['photoMedia'] ?? null))
            )
            : null;

        $featuredNews = isset($raw['featuredNews'])
            ? tap(
                PublicPageCache::hydrateModel(NewsPost::class, $raw['featuredNews']['attributes'] ?? null),
                fn (?NewsPost $p) => $p ? $hydratePost($p, $raw['featuredNews']) : null
            )
            : null;

        return [
            'greeting' => $greeting,
            'featuredNews' => $featuredNews,
            'recentNews' => PublicPageCache::hydrateCollection(NewsPost::class, $raw['recentNews'] ?? [], $hydratePost),
            'announcements' => PublicPageCache::hydrateCollection(Announcement::class, $raw['announcements'] ?? []),
            'upcomingEvents' => PublicPageCache::hydrateCollection(Event::class, $raw['upcomingEvents'] ?? []),
            'developmentNews' => PublicPageCache::hydrateCollection(NewsPost::class, $raw['developmentNews'] ?? [], $hydratePost),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cachedHomeStaticSections(int $version): array
    {
        /** @var array<string, mixed> $raw */
        $raw = Cache::remember("home.static.v{$version}", now()->addMinutes(10), function (): array {
            $unitTotals = AdministrativeUnit::query()
                ->where('is_active', true)
                ->selectRaw('unit_type, COUNT(*) as total')
                ->groupBy('unit_type')
                ->pluck('total', 'unit_type');

            $boundaries = VillageBoundary::query()
                ->orderByRaw("CASE direction WHEN 'north' THEN 1 WHEN 'south' THEN 2 WHEN 'east' THEN 3 WHEN 'west' THEN 4 ELSE 5 END")
                ->get()
                ->map(fn (VillageBoundary $b): array => $b->getAttributes())
                ->all();

            $latestSnapshot = DemographicSnapshot::published()
                ->orderByDesc('period_year')
                ->orderByDesc('period_date')
                ->first();

            $businesses = BusinessProfile::publishedPublic()
                ->with(['category', 'administrativeUnit', 'coverMedia'])
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (BusinessProfile $b): array => [
                    'attributes' => $b->getAttributes(),
                    'category' => $b->category?->getAttributes(),
                    'administrativeUnit' => $b->administrativeUnit?->getAttributes(),
                    'coverMedia' => $b->coverMedia?->getAttributes(),
                ])
                ->all();

            $products = BusinessProduct::published()
                ->where('is_featured', true)
                ->whereHas('business', fn ($q) => $q->publishedPublic())
                ->with(['business', 'mediaAsset'])
                ->latest()
                ->limit(3)
                ->get()
                ->map(fn (BusinessProduct $p): array => [
                    'attributes' => $p->getAttributes(),
                    'business' => $p->business?->getAttributes(),
                    'mediaAsset' => $p->mediaAsset?->getAttributes(),
                ])
                ->all();

            $potentials = VillagePotential::published()
                ->with(['category', 'coverMedia'])
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (VillagePotential $pt): array => [
                    'attributes' => $pt->getAttributes(),
                    'category' => $pt->category?->getAttributes(),
                    'coverMedia' => $pt->coverMedia?->getAttributes(),
                ])
                ->all();

            $documents = PublicDocument::publishedPublic()
                ->with(['category', 'mediaAsset'])
                ->orderByDesc('is_featured')
                ->orderByDesc('document_year')
                ->latest('published_at')
                ->limit(4)
                ->get()
                ->map(fn (PublicDocument $d): array => [
                    'attributes' => $d->getAttributes(),
                    'category' => $d->category?->getAttributes(),
                    'mediaAsset' => $d->mediaAsset?->getAttributes(),
                ])
                ->all();

            $albums = GalleryAlbum::published()
                ->with(['coverMedia', 'items' => fn ($q) => $q->with('mediaAsset')->limit(1)])
                ->orderByDesc('event_date')
                ->latest('published_at')
                ->limit(5)
                ->get()
                ->map(fn (GalleryAlbum $a): array => [
                    'attributes' => $a->getAttributes(),
                    'coverMedia' => $a->coverMedia?->getAttributes(),
                    'items' => $a->items->map(fn (GalleryItem $item): array => [
                        'attributes' => $item->getAttributes(),
                        'mediaAsset' => $item->mediaAsset?->getAttributes(),
                    ])->all(),
                ])
                ->all();

            $vision = VillageVision::query()
                ->where('is_current', true)
                ->with(['missions' => fn ($q) => $q->orderBy('sort_order')->limit(3)])
                ->first();

            return [
                'regionCounts' => [
                    'dusun' => (int) ($unitTotals['DUSUN'] ?? 0),
                    'rw' => (int) ($unitTotals['RW'] ?? 0),
                    'rt' => (int) ($unitTotals['RT'] ?? 0),
                ],
                'boundaries' => $boundaries,
                'latestSnapshot' => $latestSnapshot?->getAttributes(),
                'businesses' => $businesses,
                'products' => $products,
                'potentials' => $potentials,
                'documents' => $documents,
                'albums' => $albums,
                'vision' => $vision ? [
                    'attributes' => $vision->getAttributes(),
                    'missions' => $vision->missions->map(fn (VillageMission $m): array => $m->getAttributes())->all(),
                ] : null,
            ];
        });

        return [
            'regionCounts' => $raw['regionCounts'] ?? ['dusun' => 0, 'rw' => 0, 'rt' => 0],
            'boundaries' => PublicPageCache::hydrateCollection(VillageBoundary::class, $raw['boundaries'] ?? []),
            'latestSnapshot' => PublicPageCache::hydrateModel(DemographicSnapshot::class, $raw['latestSnapshot'] ?? null),
            'featuredBusinesses' => PublicPageCache::hydrateCollection(
                BusinessProfile::class,
                $raw['businesses'] ?? [],
                function (BusinessProfile $model, array $row): void {
                    $model->setRelation('category', PublicPageCache::hydrateModel(BusinessCategory::class, $row['category'] ?? null));
                    $model->setRelation('administrativeUnit', PublicPageCache::hydrateModel(AdministrativeUnit::class, $row['administrativeUnit'] ?? null));
                    $model->setRelation('coverMedia', PublicPageCache::hydrateModel(MediaAsset::class, $row['coverMedia'] ?? null));
                }
            ),
            'featuredProducts' => PublicPageCache::hydrateCollection(
                BusinessProduct::class,
                $raw['products'] ?? [],
                function (BusinessProduct $model, array $row): void {
                    $model->setRelation('business', PublicPageCache::hydrateModel(BusinessProfile::class, $row['business'] ?? null));
                    $model->setRelation('mediaAsset', PublicPageCache::hydrateModel(MediaAsset::class, $row['mediaAsset'] ?? null));
                }
            ),
            'featuredPotentials' => PublicPageCache::hydrateCollection(
                VillagePotential::class,
                $raw['potentials'] ?? [],
                function (VillagePotential $model, array $row): void {
                    $model->setRelation('category', PublicPageCache::hydrateModel(PotentialCategory::class, $row['category'] ?? null));
                    $model->setRelation('coverMedia', PublicPageCache::hydrateModel(MediaAsset::class, $row['coverMedia'] ?? null));
                }
            ),
            'featuredDocuments' => PublicPageCache::hydrateCollection(
                PublicDocument::class,
                $raw['documents'] ?? [],
                function (PublicDocument $model, array $row): void {
                    $model->setRelation('category', PublicPageCache::hydrateModel(DocumentCategory::class, $row['category'] ?? null));
                    $model->setRelation('mediaAsset', PublicPageCache::hydrateModel(MediaAsset::class, $row['mediaAsset'] ?? null));
                }
            ),
            'galleryAlbums' => PublicPageCache::hydrateCollection(
                GalleryAlbum::class,
                $raw['albums'] ?? [],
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
            ),
            'currentVision' => isset($raw['vision'])
                ? tap(
                    PublicPageCache::hydrateModel(VillageVision::class, $raw['vision']['attributes'] ?? null),
                    fn (?VillageVision $v) => $v?->setRelation(
                        'missions',
                        PublicPageCache::hydrateCollection(VillageMission::class, $raw['vision']['missions'] ?? [])
                    )
                )
                : null,
        ];
    }
}
