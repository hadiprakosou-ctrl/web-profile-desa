<?php

namespace Tests\Feature;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Models\AdminUser;
use App\Models\SiteSetting;
use App\Models\VillageComplaint;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageComplaintModuleTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $operatorData;

    private AdminUser $adminDesa;

    private AdminUser $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('private');

        $this->seed(DatabaseSeeder::class);

        $this->operatorData = AdminUser::query()->create([
            'name' => 'Operator Pembaca Aduan',
            'username' => 'operator_aduan',
            'email' => 'operator-aduan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->operatorData->assignRole('Operator Data');

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Penangan Aduan',
            'username' => 'admindesa_aduan',
            'email' => 'admindesa-aduan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Publikasi Aduan',
            'username' => 'editor_aduan',
            'email' => 'editor-aduan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_complaint_schema_preserves_phase1_forbidden_tables(): void
    {
        foreach (['complaints', 'citizen_reports', 'citizen_report_logs', 'residents'] as $forbidden) {
            $this->assertFalse(Schema::hasTable($forbidden), "Tabel {$forbidden} tidak boleh dibuat.");
        }

        $this->assertTrue(Schema::hasTable('village_complaints'));
        $this->assertTrue(Schema::hasTable('village_complaint_logs'));

        $this->get(route('pelayanan.pengaduan.index'))
            ->assertOk()
            ->assertSee('Layanan Pengaduan')
            ->assertDontSee('Lacak Tiket Pengaduan');

        // Pengaduan tidak dapat dilacak secara publik
        $this->get('/pelayanan/pengaduan/lacak')->assertNotFound();
        $this->post('/pelayanan/pengaduan/lacak', ['ticket_code' => 'ADU-2026-00001'])->assertNotFound();
    }

    public function test_public_submission_validates_attachment_encrypts_phone_and_stores_privately(): void
    {
        $this->post(route('pelayanan.pengaduan.store'), [
            'category' => ComplaintCategory::Infrastructure->value,
            'title' => 'Lampu PJU Mati di Jalan Utama',
            'description' => 'Tiga titik lampu penerangan jalan mati sejak minggu lalu sehingga gelap di malam hari.',
            'location_note' => 'RT 002 / RW 003 Kp. Pisangan',
            'reporter_name' => 'Rudi Hartono',
            'reporter_whatsapp' => '081234567890',
            'privacy_consent' => '1',
            'attachment' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('attachment');

        $this->post(route('pelayanan.pengaduan.store'), [
            'category' => ComplaintCategory::Infrastructure->value,
            'title' => 'Lampu PJU Mati di Jalan Utama',
            'description' => 'Tiga titik lampu penerangan jalan mati sejak minggu lalu sehingga gelap di malam hari.',
            'location_note' => 'RT 002 / RW 003 Kp. Pisangan',
            'reporter_name' => 'Rudi Hartono',
            'reporter_whatsapp' => '081234567890',
            'reporter_email' => 'rudi@example.test',
            'is_anonymous' => '1',
            'privacy_consent' => '1',
            'attachment' => UploadedFile::fake()->image('pju-mati.jpg', 800, 600),
        ])->assertRedirect(route('pelayanan.pengaduan.index'))
            ->assertSessionHas('success');

        $complaint = VillageComplaint::query()->with('attachmentMedia')->firstOrFail();
        $this->assertSame(ComplaintStatus::Submitted, $complaint->status);
        $this->assertTrue($complaint->is_anonymous);
        $this->assertSame('7890', $complaint->reporter_phone_last4);
        $this->assertNotSame('6281234567890', $complaint->reporter_phone_encrypted);
        $this->assertSame('6281234567890', Crypt::decryptString($complaint->reporter_phone_encrypted));
        $this->assertSame('Warga Anonim', $complaint->publicReporterLabel());

        $this->assertNotNull($complaint->attachmentMedia);
        $this->assertSame('private', $complaint->attachmentMedia->storage_disk);
        Storage::disk('private')->assertExists($complaint->attachmentMedia->storage_path);
        Storage::disk('public')->assertMissing($complaint->attachmentMedia->storage_path);
    }

    public function test_rbac_resolution_private_admin_download_and_public_summary_toggle(): void
    {
        $this->post(route('pelayanan.pengaduan.store'), [
            'category' => ComplaintCategory::Environment->value,
            'title' => 'Saluran Air Tersumbat Dekat Pertigaan',
            'description' => 'Drainase tersumbat sampah dan menyebabkan genangan air saat hujan deras.',
            'location_note' => 'RT 004 / RW 002',
            'reporter_name' => 'Sari Wulandari',
            'reporter_whatsapp' => '085611223344',
            'is_anonymous' => '1',
            'privacy_consent' => '1',
            'attachment' => UploadedFile::fake()->image('saluran.png', 640, 480),
        ])->assertRedirect(route('pelayanan.pengaduan.index'));

        $complaint = VillageComplaint::query()->firstOrFail();

        // Publik tidak dapat mengunduh lampiran atau melacak aduan
        $this->get("/pelayanan/pengaduan/unduh/{$complaint->ticket_code}/lampiran")
            ->assertNotFound();

        // Operator Data has read-only access (403 on update)
        $this->actingAs($this->operatorData, 'admin')
            ->get(route('admin.pengaduan.show', $complaint))
            ->assertOk()
            ->assertSee($complaint->ticket_code);

        $this->actingAs($this->operatorData, 'admin')
            ->put(route('admin.pengaduan.update', $complaint), [
                'status' => ComplaintStatus::InProgress->value,
                'priority' => ComplaintPriority::Normal->value,
            ])
            ->assertForbidden();

        // Admin Desa can manage & attach private resolution evidence, but cannot publish public summary
        $this->actingAs($this->adminDesa, 'admin')
            ->put(route('admin.pengaduan.update', $complaint), [
                'status' => ComplaintStatus::InProgress->value,
                'priority' => ComplaintPriority::High->value,
                'public_note' => 'Tim kebersihan desa dijadwalkan mengeruk saluran besok pagi.',
                'admin_response' => 'Laporan diterima dan tim kerja bakti segera turun ke lokasi.',
                'internal_note' => 'RAHASIA INTERNAL: koordinasi dengan Ketua RW 02.',
                'is_public_summary' => '1',
                'resolution_attachment' => UploadedFile::fake()->createWithContent(
                    'berita-acara.pdf',
                    "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n"
                ),
            ])
            ->assertRedirect(route('admin.pengaduan.show', $complaint));

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::InProgress, $complaint->status);
        $this->assertSame(ComplaintPriority::High, $complaint->priority);
        $this->assertFalse($complaint->is_public_summary);
        $this->assertNotNull($complaint->resolution_media_id);

        // Editor resolves & publishes anonymized summary to public board
        $this->actingAs($this->editor, 'admin')
            ->put(route('admin.pengaduan.update', $complaint), [
                'status' => ComplaintStatus::Resolved->value,
                'priority' => ComplaintPriority::High->value,
                'public_note' => 'Saluran telah dibersihkan dan aliran kembali lancar.',
                'admin_response' => 'Pembersihan drainase telah selesai dilaksanakan bersama warga RT 004.',
                'internal_note' => 'RAHASIA INTERNAL: selesai pukul 10.30 WIB.',
                'is_public_summary' => '1',
            ])
            ->assertRedirect(route('admin.pengaduan.show', $complaint));

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Resolved, $complaint->status);
        $this->assertTrue($complaint->is_public_summary);

        // Admin terotorisasi dapat melihat langsung (inline) & mengunduh bukti tindak lanjut dari private storage
        $complaintPreview = $this->actingAs($this->editor, 'admin')
            ->get(route('admin.pengaduan.dokumen.preview', [$complaint, 'tindak-lanjut']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('inline;', strtolower((string) $complaintPreview->headers->get('content-disposition')));

        $this->actingAs($this->editor, 'admin')
            ->get(route('admin.pengaduan.dokumen.download', [$complaint, 'tindak-lanjut']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Public board shows anonymized summary without leaking reporter name, phone, or internal note
        auth('admin')->logout();
        $this->get(route('pelayanan.pengaduan.index'))
            ->assertOk()
            ->assertSee($complaint->ticket_code)
            ->assertSee('Warga Anonim')
            ->assertSee('Pembersihan drainase telah selesai dilaksanakan')
            ->assertDontSee('Sari Wulandari')
            ->assertDontSee('085611223344')
            ->assertDontSee('6285611223344')
            ->assertDontSee('RAHASIA INTERNAL');

        // Super Admin toggles module_complaints_enabled off -> public routes 404 while preserving records
        $superAdmin = AdminUser::query()->create([
            'name' => 'Super Admin Aduan',
            'username' => 'superadmin_aduan',
            'email' => 'superadmin-aduan@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin, 'admin')
            ->put(route('admin.pengaturan.update'), [
                'module_complaints_enabled' => '0',
                'footer_copyright_year' => 2026,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertFalse(SiteSetting::isEnabled('module_complaints_enabled', true));

        auth('admin')->logout();
        $this->get(route('pelayanan.pengaduan.index'))->assertNotFound();
        $this->assertDatabaseCount('village_complaints', 1);
    }
}
