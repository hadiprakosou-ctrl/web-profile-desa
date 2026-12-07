<?php

namespace Tests\Feature;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Enums\ImportBatchStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BusinessCategory;
use App\Models\BusinessProfile;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Models\ImportBatch;
use App\Models\ImportBatchChange;
use App\Services\Import\SpreadsheetImportReader;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Subfase14StatisticsUmkmImportTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $superAdmin;

    private AdminUser $operator;

    private AdminUser $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->operator = AdminUser::query()->create([
            'name' => 'Operator Data',
            'username' => 'operatordata',
            'email' => 'operator@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->operator->assignRole('Operator Data');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Desa',
            'username' => 'editordesa',
            'email' => 'editor@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_statistics_page_preserves_historical_periods_and_hides_draft_snapshots(): void
    {
        $snap2025 = DemographicSnapshot::query()->create([
            'period_year' => 2025,
            'period_key' => 'tahunan',
            'period_date' => '2025-12-31',
            'population_total' => 11800,
            'male_total' => 5950,
            'female_total' => 5850,
            'household_total' => 3600,
            'source_note' => 'Rekap Kependudukan 2025',
            'status' => ContentStatus::Published->value,
        ]);

        $snap2026 = DemographicSnapshot::query()->create([
            'period_year' => 2026,
            'period_key' => 'semester_1',
            'period_date' => '2026-06-30',
            'population_total' => 12450,
            'male_total' => 6250,
            'female_total' => 6200,
            'household_total' => 3820,
            'source_note' => 'Profil Desa Semester I 2026',
            'status' => ContentStatus::Published->value,
        ]);

        DemographicBreakdown::query()->create([
            'snapshot_id' => $snap2026->id,
            'dimension' => 'age_group',
            'category_name' => '0-14 Tahun',
            'population_count' => 3100,
            'sort_order' => 1,
        ]);

        DemographicSnapshot::query()->create([
            'period_year' => 2027,
            'period_key' => 'semester_1',
            'period_date' => '2027-01-15',
            'population_total' => 99999,
            'source_note' => 'Draft Rahasia',
            'status' => ContentStatus::Draft->value,
        ]);

        // Default menampilkan periode terbaru yang published (2026) dan tidak menampilkan draft (2027)
        $this->get('/statistik')
            ->assertStatus(200)
            ->assertSee('12.450')
            ->assertSee('Profil Desa Semester I 2026')
            ->assertSee('Data Rincian Tingkat Pendidikan Belum Tersedia')
            ->assertDontSee('99.999');

        // Memilih histori lama 2025 tetap tersedia
        $this->get('/statistik?periode=2025-tahunan')
            ->assertStatus(200)
            ->assertSee('11.800')
            ->assertSee('Rekap Kependudukan 2025');

        // Beranda menarik angka snapshot published terbaru
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('12.450');
    }

    public function test_umkm_public_directory_enforces_contact_consent_flag(): void
    {
        $dusun = AdministrativeUnit::query()->create([
            'unit_type' => AdministrativeUnitType::Dusun->value,
            'unit_code' => 'DSN-01',
            'unit_name' => 'Dusun I',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $category = BusinessCategory::query()->firstOrFail();

        $withConsent = BusinessProfile::query()->create([
            'category_id' => $category->id,
            'business_name' => 'Kue Tradisional Bu Ani',
            'slug' => 'kue-tradisional-bu-ani',
            'owner_display_name' => 'Ibu Ani',
            'administrative_unit_id' => $dusun->id,
            'public_phone' => '081211112222',
            'public_contact_consent' => true,
            'consent_note' => 'Disetujui tertulis',
            'is_active' => true,
            'status' => ContentStatus::Published->value,
        ]);

        $withoutConsent = BusinessProfile::query()->create([
            'category_id' => $category->id,
            'business_name' => 'Jahit Mandiri Pak Budi',
            'slug' => 'jahit-mandiri-pak-budi',
            'owner_display_name' => 'Pak Budi',
            'administrative_unit_id' => $dusun->id,
            'public_phone' => '081299998888',
            'public_contact_consent' => false,
            'is_active' => true,
            'status' => ContentStatus::Published->value,
        ]);

        $this->get('/potensi/umkm')
            ->assertStatus(200)
            ->assertSee($withConsent->business_name)
            ->assertSee('https://wa.me/6281211112222')
            ->assertSee($withoutConsent->business_name)
            ->assertDontSee('081299998888')
            ->assertDontSee('6281299998888');

        $this->get('/potensi/umkm/'.$withoutConsent->slug)
            ->assertStatus(200)
            ->assertDontSee('081299998888')
            ->assertSee('Kontak usaha tidak ditampilkan di portal publik.');
    }

    public function test_import_pipeline_rejects_forbidden_nik_column_and_unsupported_extensions(): void
    {
        $csvWithNik = UploadedFile::fake()->createWithContent(
            'data_warga.csv',
            "jenis_wilayah,kode,nama,nik\nDUSUN,DSN-01,Dusun I,3216000000000001\n"
        );

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'administrative_units',
                'duplicate_policy' => 'skip',
                'file' => $csvWithNik,
            ])
            ->assertRedirect(route('admin.impor.index'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, ImportBatch::query()->count());

        // Tolak ekstensi bermakro .xlsm
        $macroFile = UploadedFile::fake()->create('data.xlsm', 10);
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'administrative_units',
                'duplicate_policy' => 'skip',
                'file' => $macroFile,
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_import_pipeline_stage_preview_commit_and_controlled_rollback(): void
    {
        $csvValid = UploadedFile::fake()->createWithContent(
            'wilayah.csv',
            "jenis_wilayah,kode,nama,kode_induk,nama_kepala_wilayah,publikasikan_nama_kepala,urutan\n".
            "DUSUN,DSN-10,Dusun Sepuluh,,Bapak Ahmad,tidak,1\n".
            "RW,RW-10,RW 010,DSN-10,,tidak,2\n"
        );

        // 1. Upload & Stage
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'administrative_units',
                'duplicate_policy' => 'skip',
                'file' => $csvValid,
            ])
            ->assertRedirect();

        $batch = ImportBatch::query()->firstOrFail();
        $this->assertSame(ImportBatchStatus::Uploaded, $batch->status);
        $this->assertSame(2, $batch->total_rows);

        // 2. Mapping & Validate -> Preview
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.validate', $batch), [
                'duplicate_policy' => 'skip',
                'mapping' => [
                    'jenis_wilayah' => 'jenis_wilayah',
                    'kode' => 'kode',
                    'nama' => 'nama',
                    'kode_induk' => 'kode_induk',
                    'nama_kepala_wilayah' => 'nama_kepala_wilayah',
                    'publikasikan_nama_kepala' => 'publikasikan_nama_kepala',
                    'urutan' => 'urutan',
                ],
            ])
            ->assertRedirect(route('admin.impor.preview', $batch));

        $batch->refresh();
        $this->assertSame(ImportBatchStatus::Preview, $batch->status);
        $this->assertSame(2, $batch->valid_rows);
        $this->assertSame(0, $batch->invalid_rows);

        // 3. Commit atomik
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.commit', $batch))
            ->assertRedirect(route('admin.impor.preview', $batch));

        $batch->refresh();
        $this->assertSame(ImportBatchStatus::Committed, $batch->status);
        $this->assertSame(2, $batch->inserted_rows);
        $this->assertSame(2, ImportBatchChange::query()->where('batch_id', $batch->id)->count());
        $this->assertDatabaseHas('administrative_units', ['unit_code' => 'DSN-10']);
        $this->assertDatabaseHas('administrative_units', ['unit_code' => 'RW-10']);

        // Operator Data tidak memiliki permission imports.rollback -> harus 403
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.rollback', $batch))
            ->assertStatus(403);

        // 4. Super Admin melakukan rollback terkendali
        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.impor.rollback', $batch))
            ->assertRedirect(route('admin.impor.preview', $batch));

        $batch->refresh();
        $this->assertSame(ImportBatchStatus::RolledBack, $batch->status);
        $this->assertDatabaseMissing('administrative_units', ['unit_code' => 'DSN-10']);
        $this->assertDatabaseMissing('administrative_units', ['unit_code' => 'RW-10']);
    }

    public function test_imported_statistics_enter_pending_review_and_prevent_duplicate_period_overwrite(): void
    {
        DemographicSnapshot::query()->create([
            'period_year' => 2025,
            'period_key' => 'semester_1',
            'period_date' => '2025-06-30',
            'population_total' => 10000,
            'source_note' => 'Periode Lama',
            'status' => ContentStatus::Published->value,
        ]);

        // Baris 1 periode baru (2026), Baris 2 menimpa periode 2025 (harus invalid!)
        $csvStats = UploadedFile::fake()->createWithContent(
            'statistik.csv',
            "tahun,periode,tanggal_data,total_penduduk,laki_laki,perempuan,jumlah_kk,sumber\n".
            "2026,semester_1,2026-06-30,12000,6000,6000,3500,Dukcapil Desa 2026\n".
            "2025,semester_1,2025-06-30,99999,50000,49999,9999,Percobaan Timpa\n"
        );

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'demographic_snapshots',
                'duplicate_policy' => 'update',
                'file' => $csvStats,
            ]);

        $batch = ImportBatch::query()->firstOrFail();

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.validate', $batch), [
                'duplicate_policy' => 'update',
                'mapping' => [
                    'tahun' => 'tahun',
                    'periode' => 'periode',
                    'tanggal_data' => 'tanggal_data',
                    'total_penduduk' => 'total_penduduk',
                    'laki_laki' => 'laki_laki',
                    'perempuan' => 'perempuan',
                    'jumlah_kk' => 'jumlah_kk',
                    'sumber' => 'sumber',
                ],
            ]);

        $batch->refresh();
        $this->assertSame(1, $batch->valid_rows);
        $this->assertSame(1, $batch->invalid_rows);

        // Commit ditolak karena masih ada baris invalid
        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.commit', $batch))
            ->assertSessionHasErrors('commit');

        // Unggah file valid saja -> commit masuk sebagai pending_review
        $csvValid = UploadedFile::fake()->createWithContent(
            'statistik_valid.csv',
            "tahun,periode,tanggal_data,total_penduduk,laki_laki,perempuan,jumlah_kk,sumber\n".
            "2026,semester_1,2026-06-30,12000,6000,6000,3500,Dukcapil Desa 2026\n"
        );

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'demographic_snapshots',
                'duplicate_policy' => 'skip',
                'file' => $csvValid,
            ]);

        $validBatch = ImportBatch::query()->latest('id')->firstOrFail();

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.validate', $validBatch), [
                'duplicate_policy' => 'skip',
                'mapping' => [
                    'tahun' => 'tahun',
                    'periode' => 'periode',
                    'tanggal_data' => 'tanggal_data',
                    'total_penduduk' => 'total_penduduk',
                    'laki_laki' => 'laki_laki',
                    'perempuan' => 'perempuan',
                    'jumlah_kk' => 'jumlah_kk',
                    'sumber' => 'sumber',
                ],
            ]);

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.commit', $validBatch))
            ->assertSessionHas('success');

        $importedSnap = DemographicSnapshot::query()
            ->where('period_year', 2026)
            ->where('period_key', 'semester_1')
            ->firstOrFail();

        // Data impor tidak langsung tayang publik (status = pending_review)
        $this->assertSame(ContentStatus::PendingReview, $importedSnap->status);

        // Editor menerbitkan -> lalu rollback harus ditolak karena sudah published
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.statistik.review', $importedSnap), ['decision' => 'approve']);

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.impor.rollback', $validBatch))
            ->assertSessionHasErrors('rollback');
    }

    public function test_csv_formula_injection_is_escaped_and_official_templates_download(): void
    {
        $this->assertSame("'=CMD()", SpreadsheetImportReader::escapeSpreadsheetCell('=CMD()'));
        $this->assertSame("'+1+1", SpreadsheetImportReader::escapeSpreadsheetCell('+1+1'));
        $this->assertSame("'-2", SpreadsheetImportReader::escapeSpreadsheetCell('-2'));
        $this->assertSame("'@SUM(A1)", SpreadsheetImportReader::escapeSpreadsheetCell('@SUM(A1)'));
        $this->assertSame('Teks Biasa', SpreadsheetImportReader::escapeSpreadsheetCell('Teks Biasa'));

        $this->actingAs($this->operator, 'admin')
            ->get(route('admin.impor.template', ['datasetKey' => 'demographic_snapshots', 'format' => 'xlsx']))
            ->assertStatus(200);

        $this->actingAs($this->operator, 'admin')
            ->get(route('admin.impor.template', ['datasetKey' => 'business_profiles', 'format' => 'csv']))
            ->assertStatus(200);
    }

    public function test_admin_can_inline_update_breakdown_numbers_and_import_flexible_columns(): void
    {
        $snapshot = DemographicSnapshot::query()->create([
            'period_year' => 2026,
            'period_key' => 'semester_1',
            'period_date' => '2026-06-30',
            'population_total' => 5000,
            'source_note' => 'Buku Induk Penduduk',
            'status' => ContentStatus::Published->value,
        ]);

        $breakdown = DemographicBreakdown::query()->create([
            'snapshot_id' => $snapshot->id,
            'dimension' => 'age_group',
            'category_name' => '0-14 Tahun',
            'population_count' => 1200,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.statistik.edit', $snapshot))
            ->assertStatus(200)
            ->assertSee('breakdown-update-'.$breakdown->id);

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.statistik.breakdowns.update', [$snapshot, $breakdown]), [
                'dimension' => 'age_group',
                'category_name' => '0-14 Tahun (Usia Sekolah Dasar)',
                'population_count' => 1350,
                'sort_order' => 2,
            ])
            ->assertRedirect(route('admin.statistik.edit', $snapshot))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('demographic_breakdowns', [
            'id' => $breakdown->id,
            'category_name' => '0-14 Tahun (Usia Sekolah Dasar)',
            'population_count' => 1350,
            'sort_order' => 2,
        ]);

        // Unggah CSV rincian dengan nama kolom berbeda & dimensi berbahasa Indonesia
        $csvFlex = "Thn,Semester,Aspek,Nama_Kelompok,Nilai,No\n2026,semester_1,Kelompok Usia,15-24 Tahun,890,3\n";
        $flexFile = UploadedFile::fake()->createWithContent('rincian-kustom.csv', $csvFlex);

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.upload'), [
                'dataset_key' => 'demographic_breakdowns',
                'duplicate_policy' => 'update',
                'file' => $flexFile,
            ])
            ->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();

        $this->actingAs($this->operator, 'admin')
            ->get(route('admin.impor.mapping', $batch))
            ->assertStatus(200)
            ->assertSee('contoh: 2026')
            ->assertSee('Kelompok Usia');

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.validate', $batch), [
                'duplicate_policy' => 'update',
                'mapping' => [
                    'tahun' => 'Thn',
                    'periode' => 'Semester',
                    'dimensi' => 'Aspek',
                    'kategori' => 'Nama_Kelompok',
                    'jumlah' => 'Nilai',
                    'urutan' => 'No',
                    'kode_wilayah' => '',
                ],
            ])
            ->assertRedirect(route('admin.impor.preview', $batch));

        $batch->refresh();
        $this->assertSame(1, $batch->valid_rows);
        $this->assertSame(0, $batch->invalid_rows);

        $this->actingAs($this->operator, 'admin')
            ->post(route('admin.impor.commit', $batch))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('demographic_breakdowns', [
            'snapshot_id' => $snapshot->id,
            'dimension' => 'age_group',
            'category_name' => '15-24 Tahun',
            'population_count' => 890,
            'sort_order' => 3,
        ]);
    }
}
