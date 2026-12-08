<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $searchableText = trim(str_replace(['%', '_', '\\'], '', $search));
        $categorySlug = trim((string) $request->query('kategori', ''));
        $year = trim((string) $request->query('tahun', ''));
        $sort = $request->query('urutan') === 'terlama' ? 'asc' : 'desc';

        $query = NewsPost::published()
            ->with(['category', 'author', 'thumbnailMedia']);

        if ($searchableText !== '') {
            $query->where(function ($q) use ($searchableText): void {
                $q->where('title', 'like', '%'.$searchableText.'%')
                    ->orWhere('excerpt', 'like', '%'.$searchableText.'%');
            });
        }

        $activeCategory = null;
        if ($categorySlug !== '') {
            $activeCategory = NewsCategory::where('slug', $categorySlug)->where('is_active', true)->first();
            if ($activeCategory) {
                $query->where('category_id', $activeCategory->id);
            }
        }

        if (ctype_digit($year) && strlen($year) === 4) {
            $query->whereYear('published_at', (int) $year);
        }

        $posts = $query
            ->orderBy('published_at', $sort)
            ->orderBy('id', $sort)
            ->paginate(9)
            ->withQueryString();

        $featuredPost = ($search === '' && $categorySlug === '' && $year === '' && $posts->currentPage() === 1)
            ? NewsPost::published()
                ->with(['category', 'thumbnailMedia'])
                ->where('is_featured', true)
                ->latest('published_at')
                ->first()
            : null;

        $years = NewsPost::published()
            ->whereNotNull('published_at')
            ->pluck('published_at')
            ->map(fn ($dt) => (int) $dt->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        $categories = NewsCategory::query()
            ->where('is_active', true)
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        $latestAnnouncements = Announcement::activePublic()
            ->orderByRaw("CASE priority WHEN 'penting' THEN 1 ELSE 2 END")
            ->latest('starts_at')
            ->limit(4)
            ->get();

        $upcomingEvents = Event::published()
            ->whereIn('event_status', ['upcoming', 'ongoing'])
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        return view('pages.informasi.berita-index', compact(
            'posts',
            'featuredPost',
            'categories',
            'activeCategory',
            'latestAnnouncements',
            'upcomingEvents',
            'years',
            'search',
            'categorySlug',
            'year',
            'sort',
        ));
    }

    public function show(string $slug): View
    {
        $post = NewsPost::published()
            ->with(['category', 'author', 'thumbnailMedia'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedPosts = NewsPost::published()
            ->with(['category', 'thumbnailMedia'])
            ->where('category_id', $post->category_id)
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('pages.informasi.berita-detail', compact('post', 'relatedPosts'))
            ->with('isPreview', false);
    }

    public function preview(NewsPost $news): Response
    {
        $news->load(['category', 'author', 'thumbnailMedia']);
        $relatedPosts = collect();

        return response()
            ->view('pages.informasi.berita-detail', [
                'post' => $news,
                'relatedPosts' => $relatedPosts,
                'isPreview' => true,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
