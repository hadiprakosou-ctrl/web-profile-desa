<?php

namespace Tests\Feature;

use App\Enums\BudgetSection;
use App\Enums\ContentStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Models\MediaAsset;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Support\PublicPageCache;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_emit_coop_permissions_and_nonced_csp_without_script_unsafe_inline(): void
    {
        $response = $this->get(route('profil.peta'));

        $response->assertOk();
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-([A-Za-z0-9+\\/=_-]+)'/", $csp);
        preg_match('/script-src([^;]*)/', $csp, $scriptDirectiveMatches);
        $this->assertNotEmpty($scriptDirectiveMatches[1] ?? '');
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptDirectiveMatches[1]);

        preg_match("/'nonce-([^']+)'/", $scriptDirectiveMatches[1], $nonceMatches);
        $nonce = $nonceMatches[1] ?? '';
        $this->assertNotSame('', $nonce);
        $response->assertSee('nonce="'.$nonce.'"', false);
    }

    public function test_admin_pages_emit_coop_no_store_and_nonced_csp(): void
    {
        $superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $response = $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        preg_match('/script-src([^;]*)/', $csp, $scriptDirectiveMatches);
        $this->assertNotEmpty($scriptDirectiveMatches[1] ?? '');
        $this->assertStringContainsString("'nonce-", $scriptDirectiveMatches[1]);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptDirectiveMatches[1]);
    }

    public function test_https_production_emits_hsts_and_upgrade_insecure_requests(): void
    {
        config(['app.env' => 'production']);

        $response = $this->get('https://satriamekar.desa.id/');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        $this->assertStringContainsString(
            'upgrade-insecure-requests',
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_backup_schedule_and_security_check_command_work(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->map(fn ($event) => (string) $event->command);

        $this->assertTrue($events->contains(fn (string $cmd) => str_contains($cmd, 'portal:backup --retention=14')));
        $this->assertTrue($events->contains(fn (string $cmd) => str_contains($cmd, 'auth:clear-resets')));

        $this->artisan('portal:security-check --strict')
            ->assertExitCode(0);

        config(['app.env' => 'production', 'app.debug' => true]);
        $this->artisan('portal:security-check --strict')
            ->assertExitCode(1);
    }

    public function test_public_layout_links_cacheable_css_and_caches_home_and_budget_queries(): void
    {
        $report = BudgetReport::query()->create([
            'fiscal_year' => 2026,
            'title' => 'APBDes Tahun Anggaran 2026',
            'source_note' => 'Perdes APBDes 2026',
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        BudgetEntry::query()->create([
            'budget_report_id' => $report->id,
            'section' => BudgetSection::Revenue,
            'category_name' => 'Dana Desa',
            'budget_amount' => 1200000000,
            'realized_amount' => 900000000,
            'sort_order' => 1,
        ]);

        $homeFirst = $this->get(route('home'))->assertOk();
        $homeFirst->assertSee('rel="stylesheet"', false);
        $homeFirst->assertDontSee('--color-brand-forest:#0B2742', false);

        $beforeHomeVer = PublicPageCache::homeVersion();
        AdministrativeUnit::query()->create([
            'unit_type' => 'DUSUN',
            'unit_code' => 'DSN-TEST-CACHE',
            'unit_name' => 'Dusun Uji Cache',
            'sort_order' => 99,
            'is_active' => true,
        ]);
        $this->assertGreaterThan($beforeHomeVer, PublicPageCache::homeVersion());

        // Warm APBDes cache, then verify repeat hit avoids budget_reports & budget_entries queries
        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_apbdes_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );
        $this->get(route('pembangunan.anggaran'))->assertOk()->assertSee('Dana Desa');

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('pembangunan.anggaran'))->assertOk()->assertSee('Dana Desa');
        $budgetSql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        $this->assertStringNotContainsString('budget_reports', $budgetSql);
        $this->assertStringNotContainsString('budget_entries', $budgetSql);

        // Updating an entry invalidates APBDes cache automatically
        $beforeBudgetVer = PublicPageCache::budgetVersion();
        BudgetEntry::query()->create([
            'budget_report_id' => $report->id,
            'section' => BudgetSection::Expenditure,
            'category_name' => 'Bidang Pembangunan',
            'budget_amount' => 500000000,
            'realized_amount' => 450000000,
            'sort_order' => 1,
        ]);
        $this->assertGreaterThan($beforeBudgetVer, PublicPageCache::budgetVersion());

        $budgetResp = $this->get(route('pembangunan.anggaran'))->assertOk()->assertSee('Bidang Pembangunan');
        $budgetResp->assertSee('<svg data-stat-chart', false);
        $budgetResp->assertDontSee('statistik-charts', false);
    }

    public function test_home_defers_map_until_click_and_webp_optimizer_shrinks_large_images(): void
    {
        VillageProfile::query()->firstOrFail()->update([
            'latitude' => -6.197538,
            'longitude' => 107.043422,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Muat Peta Interaktif')
            ->assertSee('deferUntilClick: true', false);

        $this->get(route('profil.peta'))
            ->assertOk()
            ->assertDontSee('Muat Peta Interaktif')
            ->assertSee('deferUntilClick: false', false);

        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP tidak tersedia.');
        }

        Storage::fake('public');
        $img = imagecreatetruecolor(800, 600);
        for ($y = 0; $y < 600; $y += 4) {
            $color = imagecolorallocate($img, ($y * 3) % 255, ($y * 5) % 255, ($y * 7) % 255);
            imagefilledrectangle($img, 0, $y, 800, $y + 3, $color);
        }
        ob_start();
        imagepng($img, null, 0);
        $pngData = (string) ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put('uploads/test-large.png', $pngData);
        $asset = MediaAsset::query()->create([
            'original_name' => 'test-large.png',
            'stored_name' => 'test-large.png',
            'storage_disk' => 'public',
            'storage_path' => 'uploads/test-large.png',
            'mime_type' => 'image/png',
            'size_bytes' => strlen($pngData),
            'visibility' => 'public',
        ]);

        $this->artisan('portal:optimize-images --min-kb=10')
            ->assertExitCode(0);

        $asset->refresh();
        $this->assertSame('image/webp', $asset->mime_type);
        $this->assertStringEndsWith('.webp', $asset->storage_path);
        $this->assertLessThan(strlen($pngData), $asset->size_bytes);
        Storage::disk('public')->assertExists($asset->storage_path);
        Storage::disk('public')->assertMissing('uploads/test-large.png');
    }

    public function test_citizen_aspirations_module_and_tables_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('citizen_reports'));
        $this->assertFalse(Schema::hasTable('citizen_report_logs'));
        $this->get('/aspirasi')->assertNotFound();
        $this->get('/aspirasi/lacak')->assertNotFound();
        $this->get('/admin/aspirasi')->assertNotFound();
    }

    public function test_public_pages_emit_canonical_and_og_url_without_query_string(): void
    {
        $response = $this->get(route('profil.sejarah', ['utm_source' => 'share']));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('profil.sejarah').'">', false)
            ->assertSee('<meta property="og:url" content="'.route('profil.sejarah').'">', false);
    }
}
