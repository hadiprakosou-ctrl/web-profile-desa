<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\PpidClassification;
use App\Enums\ServiceGuideCategory;
use App\Models\AdminUser;
use App\Models\PpidInformationItem;
use App\Models\PublicServiceGuide;
use App\Models\SiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceGuideAndPpidTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminDesa;

    private AdminUser $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa Layanan',
            'username' => 'admindesa_layanan',
            'email' => 'admindesa-layanan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Layanan',
            'username' => 'editor_layanan',
            'email' => 'editor-layanan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_service_guide_and_ppid_tables_respect_phase1_guardrail(): void
    {
        $this->assertFalse(Schema::hasTable('service_types'));
        $this->assertFalse(Schema::hasTable('service_requests'));
        $this->assertTrue(Schema::hasTable('public_service_guides'));
        $this->assertTrue(Schema::hasTable('ppid_information_items'));
    }

    public function test_admin_desa_submission_requires_publish_approval_and_editor_publishes_to_public(): void
    {
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.layanan.store'), [
                'title' => 'Surat Keterangan Kelahiran Desa',
                'category' => ServiceGuideCategory::PopulationAdmin->value,
                'summary' => 'Panduan pengantar pencatatan kelahiran baru sebelum pengajuan akta di Disdukcapil.',
                'requirements_text' => "Surat Keterangan Lahir Bidan/RS\nFotokopi KTP Orang Tua\nFotokopi Kartu Keluarga",
                'steps_text' => "Minta surat pengantar RT/RW\nBawa berkas ke loket pelayanan Balai Desa\nAjukan penerbitan akta ke Disdukcapil",
                'estimated_duration' => '1 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin-Jumat, 08.00-15.00 WIB',
                'sort_order' => 10,
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $guide = PublicServiceGuide::query()->where('title', 'Surat Keterangan Kelahiran Desa')->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $guide->status);
        $this->assertCount(3, $guide->requirements_json);
        $this->assertCount(3, $guide->steps_json);

        // Draft/pending review must stay hidden from public routes
        $this->get(route('layanan.show', $guide->slug))->assertNotFound();

        // Disabled by default in Phase 1 core scope until explicitly approved
        $this->get(route('layanan.index'))->assertNotFound();
        $this->get(route('ppid.index'))->assertNotFound();

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_service_guide_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        // Editor publishes the guide
        $this->actingAs($this->editor, 'admin')
            ->put(route('admin.layanan.update', $guide), [
                'title' => $guide->title,
                'slug' => $guide->slug,
                'category' => $guide->category->value,
                'summary' => $guide->summary,
                'requirements_text' => implode(PHP_EOL, $guide->requirements_json),
                'steps_text' => implode(PHP_EOL, $guide->steps_json),
                'estimated_duration' => $guide->estimated_duration,
                'fee_note' => $guide->fee_note,
                'service_hours' => $guide->service_hours,
                'sort_order' => $guide->sort_order,
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $guide->refresh();
        $this->assertSame(ContentStatus::Published, $guide->status);

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Kelahiran Desa')
            ->assertDontSee('Buka Portal PPID')
            ->assertDontSee('Subnavigasi Layanan &amp; Keterbukaan Informasi', false);

        $this->get(route('layanan.show', $guide->slug))
            ->assertOk()
            ->assertSee('Surat Keterangan Lahir Bidan/RS')
            ->assertSee('Gratis (Rp 0)')
            ->assertDontSee('name="nik"', false);

        $this->get(route('pencarian', ['q' => 'Kelahiran']))
            ->assertOk()
            ->assertSee('Surat Keterangan Kelahiran Desa');

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertSee(route('layanan.show', $guide->slug))
            ->assertSee(route('ppid.index'));
    }

    public function test_ppid_rbac_workflow_and_feature_toggle(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_service_guide_enabled'],
            ['setting_value' => '1', 'value_type' => 'boolean']
        );

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.ppid.store'), [
                'title' => 'Daftar Aset Tanah Kas Desa',
                'classification' => PpidClassification::Everytime->value,
                'responsible_unit' => 'Sekretariat Desa',
                'summary' => 'Rekapitulasi aset tetap dan tanah kas milik Pemerintah Desa Satriamekar.',
                'published_year' => 2026,
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $item = PpidInformationItem::query()->where('title', 'Daftar Aset Tanah Kas Desa')->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $item->status);

        $this->get(route('ppid.index'))
            ->assertOk()
            ->assertDontSee('Daftar Aset Tanah Kas Desa');

        $this->actingAs($this->editor, 'admin')
            ->put(route('admin.ppid.update', $item), [
                'title' => $item->title,
                'slug' => $item->slug,
                'classification' => $item->classification->value,
                'responsible_unit' => $item->responsible_unit,
                'summary' => $item->summary,
                'published_year' => $item->published_year,
                'workflow_action' => 'publish',
            ])
            ->assertRedirect();

        $this->get(route('ppid.index', ['klasifikasi' => PpidClassification::Everytime->value]))
            ->assertOk()
            ->assertSee('Daftar Aset Tanah Kas Desa')
            ->assertSee('Semua Klasifikasi')
            ->assertSee('Informasi Berkala')
            ->assertDontSee('Subnavigasi Layanan &amp; Keterbukaan Informasi', false);

        // Disable module via SiteSetting -> public routes return 404
        SiteSetting::query()->updateOrCreate(
            ['setting_key' => 'module_service_guide_enabled'],
            ['setting_value' => '0', 'value_type' => 'boolean']
        );

        $this->get(route('layanan.index'))->assertNotFound();
        $this->get(route('ppid.index'))->assertNotFound();
    }

    public function test_admin_views_receive_authenticated_admin_user_without_overwriting_user_edit_target(): void
    {
        $superAdmin = AdminUser::query()->create([
            'name' => 'Super Admin Regression',
            'username' => 'superadmin_reg',
            'email' => 'superadmin-reg@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.ppid.index'))
            ->assertOk()
            ->assertSee('Tambah Item Informasi PPID');

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.ppid.create'))
            ->assertOk();

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.layanan.index'))
            ->assertOk()
            ->assertSee('Tambah Panduan Layanan');

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.layanan.create'))
            ->assertOk();

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.peran.index'))
            ->assertOk();

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.pengguna.edit', $this->editor))
            ->assertOk()
            ->assertSee('Edit Akun Admin: '.$this->editor->username)
            ->assertSee($this->editor->name)
            ->assertSee($this->editor->username)
            ->assertSee($this->editor->email);
    }
}
