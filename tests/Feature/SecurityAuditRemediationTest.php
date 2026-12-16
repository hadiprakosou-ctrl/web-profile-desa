<?php

namespace Tests\Feature;

use App\Enums\AdministrativeUnitType;
use App\Enums\BudgetSection;
use App\Enums\ContentStatus;
use App\Enums\DemographicDimension;
use App\Enums\PpidClassification;
use App\Enums\ServiceGuideCategory;
use App\Enums\VillageWorkStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\PpidInformationItem;
use App\Models\PublicServiceGuide;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Models\VillageWork;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class SecurityAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $superAdmin;

    private AdminUser $adminDesa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa Audit',
            'username' => 'admindesa_audit',
            'email' => 'admindesa-audit@example.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');
    }

    public function test_non_publisher_cannot_publish_product_directly_or_mutate_published_children(): void
    {
        $cat = BusinessCategory::query()->firstOrFail();
        $dusun = AdministrativeUnit::query()->firstOrCreate(
            ['unit_type' => AdministrativeUnitType::Dusun->value, 'unit_code' => 'DSN-AUDIT-1'],
            ['unit_name' => 'Dusun Audit', 'sort_order' => 1, 'is_active' => true]
        );

        $draftBusiness = BusinessProfile::query()->create([
            'category_id' => $cat->id,
            'business_name' => 'UMKM Draft Audit',
            'slug' => 'umkm-draft-audit',
            'owner_display_name' => 'Pemilik Uji Draft',
            'administrative_unit_id' => $dusun->id,
            'status' => ContentStatus::Draft->value,
        ]);

        // VULN-01a: storeProduct on non-published UMKM downgrades 'published' -> PendingReview for Admin Desa
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.umkm.produk.store', $draftBusiness), [
                'business_id' => $draftBusiness->id,
                'product_name' => 'Produk Uji Workflow',
                'status' => 'published',
            ])
            ->assertRedirect();

        $product = BusinessProduct::query()->where('product_name', 'Produk Uji Workflow')->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $product->status);

        // Published parent entities must block child mutations from non-publishers (403)
        $publishedBusiness = BusinessProfile::query()->create([
            'category_id' => $cat->id,
            'business_name' => 'UMKM Terbit Audit',
            'slug' => 'umkm-terbit-audit',
            'owner_display_name' => 'Pemilik Uji Terbit',
            'administrative_unit_id' => $dusun->id,
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        $publishedProduct = BusinessProduct::query()->create([
            'business_id' => $publishedBusiness->id,
            'product_name' => 'Produk Terbit',
            'slug' => 'produk-terbit',
            'status' => ContentStatus::Published->value,
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.umkm.produk.store', $publishedBusiness), [
                'business_id' => $publishedBusiness->id,
                'product_name' => 'Produk Bypass',
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->actingAs($this->adminDesa, 'admin')
            ->delete(route('admin.umkm.produk.destroy', [$publishedBusiness, $publishedProduct]))
            ->assertForbidden();

        $budget = BudgetReport::query()->create([
            'fiscal_year' => 2026,
            'title' => 'APBDes Terbit',
            'source_note' => 'Perdes',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);
        $entry = BudgetEntry::query()->create([
            'budget_report_id' => $budget->id,
            'section' => BudgetSection::Revenue,
            'category_name' => 'Dana Desa',
            'budget_amount' => 1000000,
            'realized_amount' => 500000,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->put(route('admin.anggaran.entries.update', [$budget, $entry]), [
                'section' => BudgetSection::Revenue->value,
                'category_name' => 'Dana Desa Tampered',
                'budget_amount' => 9999999,
                'realized_amount' => 1000,
                'sort_order' => 1,
            ])
            ->assertForbidden();

        $snapshot = DemographicSnapshot::query()->create([
            'period_year' => 2026,
            'period_key' => 'audit_2026',
            'period_date' => '2026-06-01',
            'population_total' => 1000,
            'source_note' => 'BPS',
            'status' => ContentStatus::Published->value,
        ]);
        $breakdown = DemographicBreakdown::query()->create([
            'snapshot_id' => $snapshot->id,
            'dimension' => DemographicDimension::AgeGroup->value,
            'category_name' => '0-14',
            'population_count' => 200,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->delete(route('admin.statistik.breakdowns.destroy', [$snapshot, $breakdown]))
            ->assertForbidden();

        $work = VillageWork::query()->create([
            'fiscal_year' => 2026,
            'title' => 'Proyek Terbit Audit',
            'slug' => 'proyek-terbit-audit',
            'sector' => 'Infrastruktur',
            'location_note' => 'Dusun I',
            'executor_name' => 'TPK',
            'funding_source' => 'DD',
            'budget_amount' => 50000000,
            'realized_amount' => 25000000,
            'physical_progress_pct' => 50,
            'work_status' => VillageWorkStatus::Ongoing->value,
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.pembangunan.updates.store', $work), [
                'report_date' => '2026-06-15',
                'progress_pct' => 100,
                'spent_amount' => 50000000,
                'summary' => 'Ubah tanpa review',
            ])
            ->assertForbidden();
    }

    public function test_restore_command_rejects_zip_traversal_and_malicious_manifest_paths(): void
    {
        $zipPath = storage_path('app/backups/malicious-test.zip');
        @mkdir(dirname($zipPath), 0775, true);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip->addFromString('manifest.json', json_encode([
            'database_file' => '../outside.sqlite',
            'database_sha256' => hash('sha256', ''),
            'db_driver' => 'sqlite',
        ]));
        $zip->addFromString('../evil.txt', 'traversal');
        $zip->close();

        try {
            $this->artisan('portal:restore', [
                'archive' => $zipPath,
                '--verify-only' => true,
            ])->assertExitCode(1);
        } finally {
            @unlink($zipPath);
        }
    }

    public function test_external_urls_block_protocol_relative_and_non_http_schemes(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_service_guide_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.ppid.store'), [
                'title' => 'Item Protocol Relative',
                'classification' => PpidClassification::Periodic->value,
                'responsible_unit' => 'Sekretariat',
                'summary' => 'Ringkasan item uji URL aman.',
                'external_url' => '//attacker.example/phish',
                'published_year' => 2026,
                'workflow_action' => 'draft',
            ])
            ->assertSessionHasErrors('external_url');

        PpidInformationItem::query()->create([
            'title' => 'Item Legacy Protocol Relative',
            'slug' => 'item-legacy-protocol-relative',
            'classification' => PpidClassification::Periodic->value,
            'responsible_unit' => 'Sekretariat',
            'summary' => 'Uji filter tampilan.',
            'external_url' => '//attacker.example/phish',
            'published_year' => 2026,
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        $this->get(route('ppid.index'))
            ->assertOk()
            ->assertDontSee('//attacker.example/phish', false);

        $this->actingAs($this->adminDesa, 'admin')
            ->put(route('admin.profil.update'), [
                'village_name' => 'Desa Satriamekar',
                'official_name' => 'Pemerintah Desa Satriamekar',
                'subdistrict_name' => 'Tambun Utara',
                'regency_name' => 'Kabupaten Bekasi',
                'province_name' => 'Jawa Barat',
                'social_instagram' => 'ftp://invalid.example/profile',
            ])
            ->assertSessionHasErrors('social_instagram');
    }

    public function test_map_fallback_popup_uses_dom_text_and_csp_is_tightened(): void
    {
        VillageProfile::query()->firstOrFail()->update([
            'latitude' => -6.197538,
            'longitude' => 107.043422,
        ]);

        $public = $this->get(route('profil.peta'))->assertOk();
        $public->assertSee('fallbackPopup.textContent = fallbackTitle;', false);
        $public->assertDontSee('fallbackMarker.bindPopup(config.popupTitle);', false);

        $publicCsp = (string) $public->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('img-src \'self\' data: https:;', $publicCsp);

        $admin = $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();
        $adminCsp = (string) $admin->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("img-src 'self' data:", $adminCsp);
        $this->assertStringNotContainsString('fonts.googleapis.com', $adminCsp);
    }

    public function test_search_ignores_pure_wildcards_and_import_validates_xlsx_mime(): void
    {
        $newsCat = NewsCategory::query()->firstOrFail();
        NewsPost::query()->create([
            'category_id' => $newsCat->id,
            'author_id' => $this->superAdmin->id,
            'title' => 'Berita Uji Wildcard',
            'slug' => 'berita-uji-wildcard',
            'body' => '<p>Konten berita uji.</p>',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        $this->get(route('pencarian', ['q' => '%%%%']))
            ->assertOk()
            ->assertSee('Tidak Ditemukan Hasil')
            ->assertDontSee('Berita Uji Wildcard');

        $bizCat = BusinessCategory::query()->firstOrFail();
        $unit = AdministrativeUnit::query()->create([
            'unit_type' => AdministrativeUnitType::Dusun->value,
            'unit_code' => 'DSN-AUDIT',
            'unit_name' => 'Dusun Audit',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        BusinessProfile::query()->create([
            'category_id' => $bizCat->id,
            'administrative_unit_id' => $unit->id,
            'business_name' => 'Warung Kopi Nusantara',
            'slug' => 'warung-kopi-nusantara',
            'owner_display_name' => 'Pemilik Uji',
            'status' => ContentStatus::Published->value,
            'is_active' => true,
            'published_at' => now(),
        ]);

        // Wildcard '%' dan '_' dihapus sehingga 'K%pi' menjadi 'Kpi' dan tidak cocok via wildcard SQL LIKE
        $this->get(route('potensi.umkm.index', ['q' => 'K%pi']))
            ->assertOk()
            ->assertDontSee('Warung Kopi Nusantara');

        $longQuery = str_repeat('a', 150);
        $this->get(route('potensi.umkm.index', ['q' => $longQuery]))
            ->assertOk()
            ->assertViewHas('search', mb_substr($longQuery, 0, 100));

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_service_guide_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );
        PublicServiceGuide::query()->create([
            'title' => 'Pengantar KTP Elektronik',
            'slug' => 'pengantar-ktp-elektronik',
            'category' => ServiceGuideCategory::PopulationAdmin->value,
            'summary' => 'Panduan layanan pengantar KTP.',
            'requirements_json' => ['KK'],
            'steps_json' => ['Datang ke balai desa'],
            'estimated_duration' => '1 Hari',
            'fee_note' => 'Gratis',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        $this->get(route('layanan.index', ['q' => 'K_P']))
            ->assertOk()
            ->assertDontSee('Pengantar KTP Elektronik');

        $operator = AdminUser::query()->create([
            'name' => 'Operator Uji',
            'username' => 'operator_audit',
            'email' => 'operator-audit@example.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $operator->assignRole('Operator Data');

        $fakeXlsx = UploadedFile::fake()->createWithContent('palsu.xlsx', 'bukan-file-zip-xlsx');
        $this->actingAs($operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'administrative_units',
                'duplicate_policy' => 'skip',
                'file' => $fakeXlsx,
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_admin_user_password_complexity_and_super_admin_assignment_guard(): void
    {
        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.pengguna.store'), [
                'name' => 'Admin Weak Pass',
                'username' => 'weak_pass_user',
                'email' => 'weak@example.test',
                'password' => 'simplelowercase',
                'password_confirmation' => 'simplelowercase',
                'roles' => ['Admin Desa'],
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('password');

        $customManagerRole = Role::query()->create([
            'name' => 'User Manager Delegated',
            'guard_name' => 'admin',
        ]);
        $customManagerRole->givePermissionTo('users.manage');

        $delegated = AdminUser::query()->create([
            'name' => 'Delegated Manager',
            'username' => 'delegated_mgr',
            'email' => 'delegated@example.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $delegated->assignRole($customManagerRole);

        $this->actingAs($delegated, 'admin')
            ->post(route('admin.pengguna.store'), [
                'name' => 'Privilege Escalator',
                'username' => 'escalator_user',
                'email' => 'escalator@example.test',
                'password' => 'KuatSekali#2026!',
                'password_confirmation' => 'KuatSekali#2026!',
                'roles' => ['Super Admin'],
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('roles');

        $this->actingAs($delegated, 'admin')
            ->put(route('admin.pengguna.update', $this->superAdmin), [
                'name' => 'Hacked Super Admin',
                'username' => $this->superAdmin->username,
                'email' => $this->superAdmin->email,
                'roles' => ['Admin Desa'],
                'is_active' => '1',
            ])
            ->assertForbidden();
    }
}
