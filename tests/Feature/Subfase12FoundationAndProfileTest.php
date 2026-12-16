<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\OrganizationalPosition;
use App\Models\SiteSetting;
use App\Models\VillageGreeting;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class Subfase12FoundationAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_profile_and_contact_pages_are_accessible_without_login(): void
    {
        $routes = [
            '/',
            '/profil/sejarah',
            '/profil/geografis-demografis',
            '/profil/visi-misi',
            '/profil/pemerintahan',
            '/profil/wilayah',
            '/profil/peta',
            '/kontak',
            '/kebijakan-privasi',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
        }
    }

    public function test_admin_routes_redirect_unauthenticated_users_and_apply_noindex_header(): void
    {
        $response = $this->get('/admin');
        $response->assertRedirect(route('admin.login'));

        $loginPage = $this->get('/admin/login');
        $loginPage->assertStatus(200);
        $loginPage->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $loginPage->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_inactive_admin_cannot_login_and_active_admin_login_records_audit_log(): void
    {
        $inactive = AdminUser::query()->create([
            'name' => 'Akun Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => false,
        ]);

        $blocked = $this->post('/admin/login', [
            'username' => $inactive->username,
            'password' => 'Rahasia#12345',
        ]);
        $blocked->assertRedirect();
        $this->assertGuest('admin');

        $active = AdminUser::query()->where('username', 'superadmin')->firstOrFail();
        $active->update(['password_hash' => Hash::make('UjiLogin#2026!')]);

        $loginResponse = $this->post('/admin/login', [
            'username' => 'superadmin',
            'password' => 'UjiLogin#2026!',
        ]);
        $loginResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($active, 'admin');

        $log = AuditLog::query()->where('action', 'login_success')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($active->id, $log->admin_user_id);
    }

    public function test_rbac_permission_enforces_http_403_for_unauthorized_role(): void
    {
        $operator = AdminUser::query()->create([
            'name' => 'Operator Data',
            'username' => 'operatordata',
            'email' => 'operator@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $operator->assignRole('Operator Data');

        // Operator Data tidak memiliki village_profile.manage atau news.create
        $this->actingAs($operator, 'admin')
            ->get('/admin/profil')
            ->assertStatus(403);

        $this->actingAs($operator, 'admin')
            ->get('/admin/berita/buat')
            ->assertStatus(403);

        // Operator Data memiliki regions.manage
        $this->actingAs($operator, 'admin')
            ->get('/admin/wilayah')
            ->assertStatus(200);
    }

    public function test_village_profile_updates_dynamically_and_contact_form_respects_setting(): void
    {
        $admin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put('/admin/profil', [
                'village_name' => 'Desa Satriamekar',
                'official_name' => 'Pemerintah Desa Satriamekar',
                'subdistrict_name' => 'Tambun Utara',
                'regency_name' => 'Kabupaten Bekasi',
                'province_name' => 'Jawa Barat',
                'address' => 'Jl. Raya Satriamekar No. 1, Tambun Utara',
                'phone' => '021-88990011',
                'email' => 'pemdes@satriamekar.desa.id',
                'area_km2' => '4.25',
                'module_contact_form_enabled' => '0',
            ])
            ->assertRedirect(route('admin.profil.edit'));

        $this->get('/kontak')
            ->assertStatus(200)
            ->assertSee('Jl. Raya Satriamekar No. 1, Tambun Utara')
            ->assertDontSee('Kirim Pesan Resmi');

        // Submit ke POST /kontak saat modul mati harus 404
        $this->post('/kontak', [
            'sender_name' => 'Warga Uji',
            'sender_contact' => '08123456789',
            'subject' => 'Pertanyaan',
            'message' => 'Isi pertanyaan uji coba.',
            'privacy_consent' => '1',
        ])->assertStatus(404);

        // Aktifkan modul form kontak & konfigurasi Turnstile untuk uji pengiriman
        SiteSetting::query()->where('setting_key', 'module_contact_form_enabled')->update(['setting_value' => '1']);
        cache()->forget('site_settings.all');

        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.configured' => true,
        ]);

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true], 200),
        ]);

        $this->post('/kontak', [
            'sender_name' => 'Warga Uji',
            'sender_contact' => '08123456789',
            'subject' => 'Pertanyaan Jam Layanan',
            'message' => 'Mohon info jam operasional hari Jumat.',
            'privacy_consent' => '1',
            'cf-turnstile-response' => 'valid-test-token',
        ])->assertRedirect(route('kontak'));

        $this->assertSame(1, ContactMessage::query()->where('subject', 'Pertanyaan Jam Layanan')->count());
        $this->assertNotNull(VillageProfile::current()->address);
    }

    public function test_village_greeting_sanitizes_xss_on_write(): void
    {
        $admin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post('/admin/sambutan', [
                'speaker_name' => 'Kepala Desa Uji',
                'speaker_title' => 'Kepala Desa Satriamekar',
                'headline' => 'Sambutan Resmi Warga',
                'body' => '<p>Selamat datang.</p><script>alert("xss")</script>',
                'workflow_action' => 'publish',
            ])
            ->assertRedirect(route('admin.sambutan.index'));

        $greeting = VillageGreeting::query()->firstOrFail();
        $this->assertStringNotContainsString('<script>', $greeting->body);
        $this->assertStringContainsString('<p>Selamat datang.</p>', $greeting->body);

        $this->get('/')->assertSee('Sambutan Resmi Warga');
    }

    public function test_audit_log_is_append_only(): void
    {
        $log = AuditLog::query()->first();
        if (! $log) {
            $log = AuditLog::query()->create([
                'action' => 'test',
                'entity_type' => 'system',
                'summary' => 'Uji append only',
                'created_at' => now(),
            ]);
        }

        $this->expectException(LogicException::class);
        $log->update(['summary' => 'Dimodifikasi']);
    }

    public function test_village_profile_current_works_with_serialized_database_cache(): void
    {
        config(['cache.default' => 'database']);
        cache()->store('database')->clear();

        // Panggilan pertama mengisi database cache; panggilan kedua memulihkan dari cache ter-serialize
        $first = VillageProfile::current();
        $second = VillageProfile::current();

        $this->assertInstanceOf(VillageProfile::class, $first);
        $this->assertInstanceOf(VillageProfile::class, $second);
        $this->assertSame($first->village_name, $second->village_name);
    }

    public function test_admin_can_upload_village_logo_and_render_portable_storage_url(): void
    {
        Storage::fake('public');
        $admin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
        $logoFile = UploadedFile::fake()->createWithContent('logo-desa.png', $pngBinary);

        $this->actingAs($admin, 'admin')
            ->put('/admin/profil', [
                'village_name' => 'Desa Satriamekar',
                'official_name' => 'Pemerintah Desa Satriamekar',
                'subdistrict_name' => 'Tambun Utara',
                'regency_name' => 'Kabupaten Bekasi',
                'province_name' => 'Jawa Barat',
                'logo' => $logoFile,
            ])
            ->assertRedirect(route('admin.profil.edit'))
            ->assertSessionHasNoErrors();

        $profile = VillageProfile::current();
        $this->assertNotNull($profile?->logoMedia);

        $logoUrl = $profile->logoMedia->publicUrl();
        $this->assertNotNull($logoUrl);
        $this->assertStringStartsWith('/storage/uploads/', $logoUrl);
        Storage::disk('public')->assertExists($profile->logoMedia->storage_path);

        $this->actingAs($admin, 'admin')
            ->get('/admin/profil')
            ->assertStatus(200)
            ->assertSee($logoUrl);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee($logoUrl);
    }

    public function test_village_maps_render_boundary_polygon_and_settings_validate_geojson(): void
    {
        $admin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put('/admin/profil', [
                'village_name' => 'Desa Satriamekar',
                'official_name' => 'Pemerintah Desa Satriamekar',
                'subdistrict_name' => 'Tambun Utara',
                'regency_name' => 'Kabupaten Bekasi',
                'province_name' => 'Jawa Barat',
                'latitude' => -6.197538,
                'longitude' => 107.043422,
            ])
            ->assertRedirect(route('admin.profil.edit'));

        $this->get('/profil/peta')
            ->assertStatus(200)
            ->assertSee('Batas Wilayah Desa (Kemendagri)')
            ->assertSee('Buka Rute di Google Maps')
            ->assertSee('https://www.google.com/maps/search/?api=1&query=-6.197538,107.043422')
            ->assertSee('SDN Satria Mekar 01')
            ->assertSee('Klinik Dokter Wanti')
            ->assertSee('Masjid Nurul Muhajirin')
            ->assertSee('Masjid Nurul Ihsan')
            ->assertSee('Masjid Jamie Nurul Muslim')
            ->assertSee('Daftar Titik Lokasi Penting')
            ->assertSee('initVillageBoundaryMap');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Buka Rute di Google Maps')
            ->assertSee('initVillageBoundaryMap');

        $this->actingAs($admin, 'admin')
            ->put('/admin/pengaturan', [
                'module_map_enabled' => '1',
                'module_search_enabled' => '1',
                'footer_copyright_year' => 2026,
                'village_boundary_geojson' => 'bukan-json-valid',
            ])
            ->assertSessionHasErrors(['village_boundary_geojson']);
    }

    public function test_public_pages_render_mobile_only_bottom_tab_bar(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('aria-label="Navigasi Mobile Bawah"', false)
            ->assertSee('md:hidden fixed right-4 bottom-4 z-[60]', false)
            ->assertSee('h-12 min-w-[116px]', false)
            ->assertSee('bg-[#081D2E]/90', false)
            ->assertSee('hidden md:flex lg:hidden h-11 w-11', false)
            ->assertSee('Menu')
            ->assertSee('Tutup')
            ->assertSee('Menu Portal Desa')
            ->assertDontSee('Menu Cepat Warga')
            ->assertDontSee('backdrop-blur-[2px]', false)
            ->assertDontSee('drawer-search-input', false)
            ->assertSee('mobile-search-input', false)
            ->assertSee('translate-x-full', false)
            ->assertDontSee('translate-y-full', false)
            ->assertDontSee('Pembangunan Desa')
            ->assertDontSee('APBDes &amp; Anggaran', false)
            ->assertDontSee('Panduan Layanan Surat')
            ->assertDontSee('Portal PPID Desa');
    }

    public function test_development_page_and_live_office_hours_status_render_properly(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('WIB')
            ->assertDontSee('Pembangunan &amp; Perencanaan Desa', false);

        $this->get('/pembangunan-desa')->assertNotFound();

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_development_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('WIB')
            ->assertSee('Pembangunan &amp; Perencanaan Desa', false);

        $this->get('/kontak')
            ->assertStatus(200)
            ->assertSee('WIB')
            ->assertSee('Jam Operasional Pelayanan');

        $this->get('/pembangunan-desa')
            ->assertStatus(200)
            ->assertSee('Pembangunan &amp; Perencanaan Desa', false)
            ->assertSee('Kabar Pelaksanaan Pembangunan Desa')
            ->assertSee('Dokumen Perencanaan &amp; Laporan', false)
            ->assertSee('Program Pembangunan')
            ->assertSee('Realisasi Pembangunan')
            ->assertDontSee('Semua Dokumen Publik')
            ->assertDontSee('Informasi Publik (PPID)')
            ->assertDontSee('Statistik Warga');

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee(route('pembangunan.index'), false);
    }

    public function test_admin_can_edit_and_delete_village_official(): void
    {
        $admin = AdminUser::query()->create([
            'name' => 'Admin Perangkat Test',
            'username' => 'admin_perangkat_test',
            'email' => 'admin-perangkat@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin Desa');

        $position = OrganizationalPosition::query()->first() ?? OrganizationalPosition::query()->create([
            'position_code' => 'KADES_TEST',
            'position_name' => 'Kepala Desa Uji',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $official = VillageOfficial::query()->create([
            'position_id' => $position->id,
            'name' => 'Kepala Desa Awal',
            'display_order' => 1,
            'is_active' => true,
            'status' => 'published',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.perangkat.index', ['edit' => $official->id]))
            ->assertOk()
            ->assertSee('Edit Perangkat Desa: '.$official->name)
            ->assertSee('Perbarui Data Perangkat');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.perangkat.update', $official), [
                'position_id' => $official->position_id,
                'name' => 'H. Nama Kepala Desa Resmi',
                'bio' => 'Profil kepala desa yang diperbarui.',
                'display_order' => 1,
                'is_active' => '1',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.perangkat.index'));

        $this->assertSame('H. Nama Kepala Desa Resmi', $official->fresh()->name);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.perangkat.destroy', $official))
            ->assertRedirect(route('admin.perangkat.index'));

        $this->assertDatabaseMissing('village_officials', ['id' => $official->id]);
    }
}
