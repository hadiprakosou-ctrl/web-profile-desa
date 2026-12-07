<?php

namespace Tests\Feature;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Enums\VillageWorkStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\SiteSetting;
use App\Models\VillageWork;
use Database\Seeders\BudgetTransparencySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentMonitoringSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DevelopmentMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $superAdmin;

    private AdminUser $adminDesa;

    private AdminUser $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_development_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa Proyek',
            'username' => 'admindesa_proyek',
            'email' => 'admindesa-proyek@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Proyek',
            'username' => 'editor_proyek',
            'email' => 'editor-proyek@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_development_monitoring_tables_respect_phase1_guardrail(): void
    {
        $this->assertFalse(Schema::hasTable('development_projects'));
        $this->assertTrue(Schema::hasTable('village_works'));
        $this->assertTrue(Schema::hasTable('village_work_updates'));
    }

    public function test_admin_can_create_work_and_log_progress_with_rbac_enforcement(): void
    {
        $dusun = AdministrativeUnit::query()->firstOrCreate(
            ['unit_type' => AdministrativeUnitType::Dusun->value, 'unit_code' => 'DSN-01'],
            ['unit_name' => 'Dusun I', 'sort_order' => 1, 'is_active' => true]
        );

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.pembangunan.index'))
            ->assertOk();

        // Admin Desa tries publish -> downgraded to PendingReview
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.pembangunan.store'), [
                'fiscal_year' => 2026,
                'administrative_unit_id' => $dusun->id,
                'title' => 'Pemasangan PJU Tenaga Surya Jalan Poros',
                'sector' => 'Pelaksanaan Pembangunan Desa',
                'location_note' => 'Jalan Poros Dusun I',
                'executor_name' => 'TPK Dusun I',
                'funding_source' => 'Dana Desa (DD)',
                'budget_amount' => 120000000,
                'realized_amount' => 60000000,
                'physical_progress_pct' => 50,
                'work_status' => VillageWorkStatus::Ongoing->value,
                'start_date' => '2026-04-01',
                'target_end_date' => '2026-06-30',
                'description' => '<p>Pemasangan 24 titik lampu PJU tenaga surya.</p>',
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $work = VillageWork::query()->where('title', 'Pemasangan PJU Tenaga Surya Jalan Poros')->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $work->status);

        // Log progress update reaching 100%
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.pembangunan.updates.store', $work), [
                'report_date' => '2026-05-15',
                'progress_pct' => 100,
                'spent_amount' => 118500000,
                'summary' => 'Seluruh 24 titik PJU telah terpasang dan menyala normal.',
            ])
            ->assertRedirect();

        $work->refresh();
        $this->assertSame(100, $work->physical_progress_pct);
        $this->assertSame(118500000, $work->realized_amount);
        $this->assertSame(VillageWorkStatus::Completed, $work->work_status);

        // PendingReview work is hidden from public detail until approved
        $this->get(route('pembangunan.realisasi.show', $work->slug))->assertNotFound();

        // Admin Desa is blocked (403) from review endpoint
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.pembangunan.review', $work), ['decision' => 'approve'])
            ->assertForbidden();

        // Editor approves -> visible publicly
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.pembangunan.review', $work), ['decision' => 'approve'])
            ->assertRedirect();

        $this->assertSame(ContentStatus::Published, $work->fresh()->status);

        $this->get(route('pembangunan.realisasi.show', $work->slug))
            ->assertOk()
            ->assertSee('Pemasangan PJU Tenaga Surya Jalan Poros')
            ->assertSee('Seluruh 24 titik PJU telah terpasang dan menyala normal.')
            ->assertSee('100%');
    }

    public function test_public_realisasi_page_filters_by_year_and_respects_module_toggle(): void
    {
        $this->seed(BudgetTransparencySeeder::class);
        $this->seed(DevelopmentMonitoringSeeder::class);

        $this->get(route('pembangunan.realisasi'))
            ->assertOk()
            ->assertSee('Realisasi Pembangunan Desa')
            ->assertSee('Normalisasi Saluran Drainase & Tanggul Kampung Pisangan');

        $this->get(route('pembangunan.realisasi', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Revitalisasi Posyandu Terintegrasi & Pojok Literasi Anak TA 2025')
            ->assertDontSee('Peningkatan Jalan Lingkungan Rabat Beton Gang Melati RW 03');

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertSee(route('pembangunan.realisasi'), false);

        // Disable module_development_enabled -> both /pembangunan-desa and /pembangunan-desa/realisasi return 404
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.pengaturan.update'), [
                'module_map_enabled' => '1',
                'module_search_enabled' => '1',
                'module_development_enabled' => '0',
                'module_apbdes_enabled' => '1',
                'footer_copyright_year' => 2026,
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('pembangunan.realisasi'))->assertNotFound();
    }
}
