<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DocumentCategory;
use App\Models\PublicDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function show(string $slug): View
    {
        $document = PublicDocument::publishedPublic()
            ->with(['category', 'mediaAsset'])
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($document->isDownloadableByPublic(), 404);

        return view('pages.dokumen.detail', compact('document'));
    }

    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $searchableText = trim(str_replace(['%', '_', '\\'], '', $search));
        $categorySlug = trim((string) $request->query('kategori', ''));
        $year = trim((string) $request->query('tahun', ''));

        $documents = PublicDocument::publishedPublic()
            ->with(['category', 'mediaAsset'])
            ->when($searchableText !== '', function ($q) use ($searchableText): void {
                $q->where(function ($sub) use ($searchableText): void {
                    $sub->where('title', 'like', '%'.$searchableText.'%')
                        ->orWhere('document_number', 'like', '%'.$searchableText.'%')
                        ->orWhere('description', 'like', '%'.$searchableText.'%');
                });
            })
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when(ctype_digit($year), fn ($q) => $q->where('document_year', (int) $year))
            ->orderByDesc('document_year')
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $categories = DocumentCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $years = PublicDocument::publishedPublic()
            ->distinct()
            ->orderByDesc('document_year')
            ->pluck('document_year');

        return view('pages.dokumen.index', compact(
            'documents',
            'categories',
            'years',
            'search',
            'categorySlug',
            'year',
        ));
    }

    public function download(string $slug): StreamedResponse
    {
        $document = PublicDocument::query()
            ->with('mediaAsset')
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $document->isDownloadableByPublic()) {
            abort(404);
        }

        $asset = $document->mediaAsset;
        $disk = Storage::disk('private');

        if (! $disk->exists($asset->storage_path)) {
            abort(404);
        }

        $document->increment('download_count');

        $extension = strtolower(pathinfo($asset->stored_name, PATHINFO_EXTENSION) ?: 'pdf');
        $safeFilename = $document->slug.'.'.$extension;

        return $disk->download($asset->storage_path, $safeFilename, [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
