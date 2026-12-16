<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\NewsPost;
use App\Models\PublicDocument;
use App\Models\PublicServiceGuide;
use App\Models\SiteSetting;
use App\Models\VillageWork;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SeoController extends Controller
{
    public function robots(): Response
    {
        if (! config('desa.seo.allow_indexing')) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $sitemapUrl = route('seo.sitemap');
            $body = "User-agent: *\nDisallow: /admin/\nDisallow: /admin\nSitemap: {$sitemapUrl}\n";
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        $urls = $this->sitemapUrls();

        $xml = view('pages.seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function sitemapPage(): View
    {
        return view('pages.seo.sitemap-page', ['urls' => $this->sitemapUrls()]);
    }

    private function sitemapUrls(): Collection
    {
        $staticUrls = [
            route('home'),
            route('profil.sejarah'),
            route('profil.geografis'),
            route('profil.visi-misi'),
            route('profil.pemerintahan'),
            route('profil.wilayah'),
            route('profil.peta'),
            route('informasi.berita.index'),
            route('informasi.pengumuman.index'),
            route('informasi.agenda.index'),
            route('statistik.index'),
        ];

        if (SiteSetting::isEnabled('module_development_enabled', false)) {
            $staticUrls[] = route('pembangunan.index');
            $staticUrls[] = route('pembangunan.realisasi');
        }
        if (SiteSetting::isEnabled('module_apbdes_enabled', false)) {
            $staticUrls[] = route('pembangunan.anggaran');
        }
        if (SiteSetting::isEnabled('module_service_guide_enabled', false)) {
            $staticUrls[] = route('layanan.index');
            $staticUrls[] = route('ppid.index');
        }
        if (SiteSetting::isEnabled('module_letter_submission_enabled', false)) {
            $staticUrls[] = route('pelayanan.surat.index');
        }
        if (SiteSetting::isEnabled('module_complaints_enabled', true)) {
            $staticUrls[] = route('pelayanan.pengaduan.index');
        }

        array_push($staticUrls,
            route('potensi.index'),
            route('potensi.umkm.index'),
            route('galeri.index'),
            route('galeri.video'),
            route('dokumen.index'),
            route('seo.sitemap.page'),
            route('kontak'),
            route('kebijakan-privasi'),
        );

        $urls = collect($staticUrls)->map(fn (string $url) => [
            'loc' => $url,
            'lastmod' => now()->toAtomString(),
        ]);

        NewsPost::published()->get(['slug', 'updated_at'])->each(function (NewsPost $post) use ($urls): void {
            $urls->push(['loc' => route('informasi.berita.show', $post->slug), 'lastmod' => $post->updated_at->toAtomString()]);
        });

        Announcement::activePublic()->get(['slug', 'updated_at'])->each(function (Announcement $item) use ($urls): void {
            $urls->push(['loc' => route('informasi.pengumuman.show', $item->slug), 'lastmod' => $item->updated_at->toAtomString()]);
        });

        Event::published()->get(['slug', 'updated_at'])->each(function (Event $event) use ($urls): void {
            $urls->push(['loc' => route('informasi.agenda.show', $event->slug), 'lastmod' => $event->updated_at->toAtomString()]);
        });

        BusinessProfile::publishedPublic()->get(['slug', 'updated_at'])->each(function (BusinessProfile $umkm) use ($urls): void {
            $urls->push(['loc' => route('potensi.umkm.show', $umkm->slug), 'lastmod' => $umkm->updated_at->toAtomString()]);
        });

        BusinessProduct::published()
            ->whereHas('business', fn ($q) => $q->publishedPublic())
            ->get(['slug', 'updated_at'])
            ->each(function (BusinessProduct $product) use ($urls): void {
                $urls->push(['loc' => route('potensi.produk.show', $product->slug), 'lastmod' => $product->updated_at->toAtomString()]);
            });

        GalleryAlbum::published()->get(['slug', 'updated_at'])->each(function (GalleryAlbum $album) use ($urls): void {
            $urls->push(['loc' => route('galeri.show', $album->slug), 'lastmod' => $album->updated_at->toAtomString()]);
        });

        PublicDocument::publishedPublic()->get(['slug', 'updated_at'])->each(function (PublicDocument $document) use ($urls): void {
            $urls->push(['loc' => route('dokumen.show', $document->slug), 'lastmod' => $document->updated_at->toAtomString()]);
        });

        if (SiteSetting::isEnabled('module_development_enabled', false)) {
            VillageWork::published()->get(['slug', 'updated_at'])->each(function (VillageWork $work) use ($urls): void {
                $urls->push(['loc' => route('pembangunan.realisasi.show', $work->slug), 'lastmod' => $work->updated_at->toAtomString()]);
            });
        }

        if (SiteSetting::isEnabled('module_service_guide_enabled', false)) {
            PublicServiceGuide::published()->get(['slug', 'updated_at'])->each(function (PublicServiceGuide $guide) use ($urls): void {
                $urls->push(['loc' => route('layanan.show', $guide->slug), 'lastmod' => $guide->updated_at->toAtomString()]);
            });
        }

        return $urls;
    }
}
