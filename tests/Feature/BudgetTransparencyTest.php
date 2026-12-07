<?php

namespace Tests\Feature;

use App\Enums\BudgetSection;
use App\Enums\ContentStatus;
use App\Models\AdminUser;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Models\SiteSetting;
use Database\Seeders\BudgetTransparencySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BudgetTransparencyTest extends TestCase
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
            ['setting_key' => 'module_apbdes_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa',
            'username' => 'admindesa_apbdes',
            'email' => 'admindesa-apbdes@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Desa',
            'username' => 'editor_apbdes',
            'email' => 'editor-apbdes@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_budget_schema_respects_guardrails_and_normalizes_tables(): void
    {
        $this->assertFalse(Schema::hasTable('apbdes_budgets'));
        $this->assertTrue(Schema::hasTable('budget_reports'));
        $this->assertTrue(Schema::hasTable('budget_entries'));
    }

    public function test_admin_desa_can_manage_draft_and_entries_but_cannot_review_or_publish(): void
    {
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.anggaran.index'))
            ->assertOk();

        // Admin Desa tries to store with publish action -> downgraded to PendingReview
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.anggaran.store'), [
                'fiscal_year' => 2027,
                'title' => 'APBDes Desa Satriamekar Tahun Anggaran 2027',
                'source_note' => 'Perdes APBDes No. 01 Tahun 2027',
                'realization_cutoff_date' => '2027-03-31',
                'notes' => 'Rancangan awal APBDes.',
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $report = BudgetReport::query()->where('fiscal_year', 2027)->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $report->status);

        // Add Pendapatan & Belanja entries
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.anggaran.entries.store', $report), [
                'section' => BudgetSection::Revenue->value,
                'category_name' => 'Dana Desa',
                'budget_amount' => 1200000000,
                'realized_amount' => 600000000,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.anggaran.entries.store', $report), [
                'section' => BudgetSection::Expenditure->value,
                'category_name' => 'Pelaksanaan Pembangunan Desa',
                'budget_amount' => 900000000,
                'realized_amount' => 450000000,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $entry = BudgetEntry::query()
            ->where('budget_report_id', $report->id)
            ->where('category_name', 'Dana Desa')
            ->firstOrFail();

        // Admin Desa is blocked from calling review/publish endpoint
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.anggaran.review', $report), [
                'decision' => 'approve',
            ])
            ->assertForbidden();

        // Editor approves & publishes
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.anggaran.review', $report), [
                'decision' => 'approve',
            ])
            ->assertRedirect();

        $this->assertSame(ContentStatus::Published, $report->fresh()->status);

        // Super Admin performs inline entry update & deletes extra entry
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.anggaran.entries.update', [$report, $entry]), [
                'section' => BudgetSection::Revenue->value,
                'category_name' => 'Dana Desa (DD)',
                'budget_amount' => 1300000000,
                'realized_amount' => 750000000,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $entry->refresh();
        $this->assertSame('Dana Desa (DD)', $entry->category_name);
        $this->assertSame(1300000000, $entry->budget_amount);
        $this->assertSame(750000000, $entry->realized_amount);

        // Unpublished reports must not be shown publicly even with ?tahun=
        $draftReport = BudgetReport::query()->create([
            'fiscal_year' => 2028,
            'title' => 'Draft 2028 Rahasia',
            'source_note' => 'Draft Internal',
            'status' => ContentStatus::Draft,
            'created_by' => $this->superAdmin->id,
        ]);

        $this->get(route('pembangunan.anggaran', ['tahun' => $draftReport->fiscal_year]))
            ->assertOk()
            ->assertDontSee('Draft 2028 Rahasia');
    }

    public function test_public_budget_page_displays_seeded_kpis_charts_tables_year_switch_and_sitemap(): void
    {
        $this->seed(BudgetTransparencySeeder::class);

        $response2026 = $this->get(route('pembangunan.anggaran'));
        $response2026->assertOk()
            ->assertSee('Pembangunan dan Transparansi')
            ->assertSee('Ringkasan APBDes 2026')
            ->assertSee('Sumber Pendapatan')
            ->assertSee('Belanja per Bidang')
            ->assertSee('Realisasi Anggaran')
            ->assertSee('Dana Desa')
            ->assertSee('Pelaksanaan Pembangunan Desa')
            ->assertSee('data-stat-chart', false)
            ->assertSee('data-chart-type="doughnut"', false)
            ->assertSee('Grafik Sumber Pendapatan APBDes 2026');

        // Switch fiscal year to 2025
        $this->get(route('pembangunan.anggaran', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Ringkasan APBDes 2025')
            ->assertSee('Perdes Pertanggungjawaban Realisasi APBDes TA 2025');

        // Sitemap contains the public APBDes route
        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertSee(route('pembangunan.anggaran'), false);
    }
}
