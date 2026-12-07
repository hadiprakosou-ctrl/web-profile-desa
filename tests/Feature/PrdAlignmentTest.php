<?php

namespace Tests\Feature;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\SiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrdAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();
    }

    public function test_product_detail_page_respects_status_and_contact_consent_and_appears_in_search_and_sitemap(): void
    {
        $category = BusinessCategory::query()->firstOrCreate(
            ['slug' => 'kuliner'],
            ['name' => 'Kuliner Lokal', 'is_active' => true]
        );

        $dusun = AdministrativeUnit::query()->firstOrCreate(
            ['unit_type' => AdministrativeUnitType::Dusun->value, 'unit_code' => 'DSN-01'],
            ['unit_name' => 'Dusun I', 'sort_order' => 1, 'is_active' => true]
        );

        $publicUmkm = BusinessProfile::query()->create([
            'category_id' => $category->id,
            'administrative_unit_id' => $dusun->id,
            'business_name' => 'Dapur Rengginang Makmur',
            'slug' => 'dapur-rengginang-makmur',
            'description' => 'Olahan camilan tradisional desa.',
            'owner_display_name' => 'Ibu Sari',
            'public_phone' => '081234567890',
            'public_contact_consent' => true,
            'is_active' => true,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $privateContactUmkm = BusinessProfile::query()->create([
            'category_id' => $category->id,
            'administrative_unit_id' => $dusun->id,
            'business_name' => 'Kerajinan Anyam Senyap',
            'slug' => 'kerajinan-anyam-senyap',
            'description' => 'Produk kerajinan bambu.',
            'owner_display_name' => 'Pak Budi',
            'public_phone' => '089988776655',
            'public_contact_consent' => false,
            'is_active' => true,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $pubProduct = BusinessProduct::query()->create([
            'business_id' => $publicUmkm->id,
            'product_name' => 'Rengginang Ketan Gurih',
            'slug' => 'rengginang-ketan-gurih',
            'description' => 'Ketan putih pilihan digoreng renyah.',
            'packaging_info' => 'Toples 500 gram',
            'certification_note' => 'P-IRT 205321601001-29',
            'price_label' => 'Rp 25.000',
            'price_updated_at' => now()->subDays(2),
            'is_featured' => true,
            'status' => ContentStatus::Published,
        ]);

        $privContactProduct = BusinessProduct::query()->create([
            'business_id' => $privateContactUmkm->id,
            'product_name' => 'Tas Anyaman Bambu',
            'slug' => 'tas-anyaman-bambu',
            'description' => 'Tas ramah lingkungan buatan warga.',
            'status' => ContentStatus::Published,
        ]);

        $draftProduct = BusinessProduct::query()->create([
            'business_id' => $publicUmkm->id,
            'product_name' => 'Produk Draft Tersembunyi',
            'slug' => 'produk-draft-tersembunyi',
            'status' => ContentStatus::Draft,
        ]);

        $this->get(route('potensi.produk.show', $pubProduct->slug))
            ->assertOk()
            ->assertSee('Rengginang Ketan Gurih')
            ->assertSee('Toples 500 gram')
            ->assertSee('P-IRT 205321601001-29')
            ->assertSee('Rp 25.000')
            ->assertSee('Pesan / Hubungi via WhatsApp')
            ->assertSee('wa.me/6281234567890');

        $this->get(route('potensi.produk.show', $privContactProduct->slug))
            ->assertOk()
            ->assertSee('Tas Anyaman Bambu')
            ->assertDontSee('089988776655')
            ->assertSee('Kontak pemesanan langsung tidak dipublikasikan');

        $this->get(route('potensi.produk.show', $draftProduct->slug))
            ->assertNotFound();

        $this->get(route('pencarian', ['q' => 'Rengginang']))
            ->assertOk()
            ->assertSee('Produk Lokal')
            ->assertSee('Rengginang Ketan Gurih')
            ->assertDontSee('Produk Draft Tersembunyi');

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertSee(route('potensi.produk.show', $pubProduct->slug), false)
            ->assertDontSee(route('potensi.produk.show', $draftProduct->slug), false);
    }

    public function test_news_index_can_filter_by_publication_year(): void
    {
        $cat = NewsCategory::query()->firstOrCreate(
            ['slug' => 'pemerintahan'],
            ['name' => 'Pemerintahan', 'is_active' => true]
        );

        NewsPost::query()->create([
            'category_id' => $cat->id,
            'author_id' => $this->superAdmin->id,
            'title' => 'Laporan Tahun 2025 Selesai',
            'slug' => 'laporan-tahun-2025-selesai',
            'body' => '<p>Konten berita 2025.</p>',
            'status' => ContentStatus::Published,
            'published_at' => now()->setYear(2025),
        ]);

        NewsPost::query()->create([
            'category_id' => $cat->id,
            'author_id' => $this->superAdmin->id,
            'title' => 'Agenda Awal 2026 Dimulai',
            'slug' => 'agenda-awal-2026-dimulai',
            'body' => '<p>Konten berita 2026.</p>',
            'status' => ContentStatus::Published,
            'published_at' => now()->setYear(2026),
        ]);

        $this->get(route('informasi.berita.index', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Laporan Tahun 2025 Selesai')
            ->assertDontSee('Agenda Awal 2026 Dimulai');
    }

    public function test_optional_non_phase1_modules_can_be_toggled_without_removing_data(): void
    {
        // Default Phase 1 core release hides optional non-Phase-1 modules until approved
        $this->assertFalse(SiteSetting::isEnabled('module_development_enabled', false));
        $this->assertFalse(SiteSetting::isEnabled('module_apbdes_enabled', false));
        $this->assertFalse(SiteSetting::isEnabled('module_service_guide_enabled', false));

        $this->get(route('pembangunan.index'))->assertNotFound();
        $this->get(route('pembangunan.anggaran'))->assertNotFound();
        $this->get(route('layanan.index'))->assertNotFound();
        $this->get(route('ppid.index'))->assertNotFound();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Portal Pembangunan Desa')
            ->assertDontSee('APBDes &amp; Anggaran', false)
            ->assertDontSee('Panduan Layanan Surat')
            ->assertDontSee('Portal PPID Desa');

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertDontSee(route('pembangunan.index'), false)
            ->assertDontSee(route('pembangunan.anggaran'), false)
            ->assertDontSee(route('layanan.index'), false)
            ->assertDontSee(route('ppid.index'), false);

        // Toggle ON cleanly enables routes, navigation, and sitemap
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.pengaturan.update'), [
                'module_map_enabled' => '1',
                'module_search_enabled' => '1',
                'module_development_enabled' => '1',
                'module_apbdes_enabled' => '1',
                'module_service_guide_enabled' => '1',
                'footer_copyright_year' => 2026,
            ])
            ->assertRedirect(route('admin.pengaturan.edit'))
            ->assertSessionHasNoErrors();

        $this->get(route('pembangunan.index'))->assertOk();
        $this->get(route('pembangunan.anggaran'))->assertOk();
        $this->get(route('layanan.index'))->assertOk();
        $this->get(route('ppid.index'))->assertOk();

        // Toggle back OFF hides routes & navigation without removing data
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.pengaturan.update'), [
                'module_map_enabled' => '1',
                'module_search_enabled' => '1',
                'module_development_enabled' => '0',
                'module_apbdes_enabled' => '0',
                'module_service_guide_enabled' => '0',
                'footer_copyright_year' => 2026,
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('pembangunan.index'))->assertNotFound();
        $this->get(route('pembangunan.anggaran'))->assertNotFound();
        $this->get(route('layanan.index'))->assertNotFound();
        $this->get(route('ppid.index'))->assertNotFound();
    }
}
