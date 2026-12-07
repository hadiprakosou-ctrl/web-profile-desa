<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\VillageVideo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('kategori', ''));
        $year = trim((string) $request->query('tahun', ''));

        $albums = GalleryAlbum::published()
            ->with(['coverMedia', 'items' => fn ($q) => $q->with('mediaAsset')->limit(1)])
            ->withCount('items')
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when(ctype_digit($year), fn ($q) => $q->whereYear('event_date', (int) $year))
            ->orderByDesc('event_date')
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = GalleryAlbum::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $years = GalleryAlbum::published()
            ->whereNotNull('event_date')
            ->get(['event_date'])
            ->map(fn (GalleryAlbum $a) => $a->event_date->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('pages.galeri.index', compact('albums', 'categories', 'years', 'category', 'year'));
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
