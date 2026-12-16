<?php

namespace Tests\Feature;

use App\Enums\LetterApplicationStatus;
use App\Models\AdminUser;
use App\Models\LetterApplication;
use App\Models\LetterDocument;
use App\Models\LetterType;
use App\Models\SiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterApplicationModuleTest extends TestCase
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
            'name' => 'Operator Pembaca Surat',
            'username' => 'operator_surat',
            'email' => 'operator-surat@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->operatorData->assignRole('Operator Data');

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Perangkat Desa Surat',
            'username' => 'admindesa_surat',
            'email' => 'admindesa-surat@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Pejabat Penerbit',
            'username' => 'penerbit_surat',
            'email' => 'penerbit@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');
    }

    public function test_twelve_letter_types_seeded_and_public_tracing_is_disabled(): void
    {
        foreach (['residents', 'citizens', 'resident_documents', 'service_types', 'service_requests'] as $forbidden) {
            $this->assertFalse(Schema::hasTable($forbidden), "Tabel {$forbidden} tidak boleh dibuat.");
        }

        foreach ([
            'letter_types',
            'letter_requirements',
            'letter_templates',
            'letter_applications',
            'letter_application_data',
            'letter_documents',
            'letter_status_histories',
        ] as $expectedTable) {
            $this->assertTrue(Schema::hasTable($expectedTable));
        }

        $this->assertSame(12, LetterType::query()->active()->count());

        $this->get(route('pelayanan.surat.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('Surat Keterangan Ahli Waris')
            ->assertSee('Surat Keterangan Riwayat Tanah')
            ->assertSee('Surat Pengantar SKCK')
            ->assertDontSee('Lacak Pengajuan Surat');

        $this->get(route('pelayanan.surat.create', 'surat-keterangan-usaha'))
            ->assertOk()
            ->assertSee('Surat Keterangan Usaha (SKU)')
            ->assertSee('Nama Usaha');

        $this->get(route('pelayanan.surat.create', 'surat-keterangan-ahli-waris'))
            ->assertOk()
            ->assertSee('Daftar Seluruh Ahli Waris');

        // Warga tidak bisa men-trace surat yang diajukan
        $this->get('/pelayanan/lacak')->assertNotFound();
        $this->post('/pelayanan/lacak', ['registration_number' => 'SRT-2026-00001'])->assertNotFound();
    }

    public function test_public_submission_validates_fields_encrypts_pii_and_redirects_to_catalog(): void
    {
        $this->post(route('pelayanan.surat.store', 'surat-keterangan-domisili'), [
            'applicant_name' => 'Siti Aminah',
            'nik' => '3216012304950001',
            'kk_number' => '3216012304950099',
            'birth_place' => 'Bekasi',
            'birth_date' => now()->format('Y-m-d'),
            'gender' => 'P',
            'address' => 'Kp. Pisangan RT 002/003 Desa Satriamekar',
            'whatsapp_number' => '081234567890',
            'purpose' => 'Persyaratan administrasi perbankan',
            'fields' => [
                'alamat_ktp' => 'Kp. Pisangan RT 002/003',
                'alamat_domisili' => 'Kp. Pisangan RT 002/003',
                'tinggal_sejak' => '2018-01-10',
                'status_tempat_tinggal' => 'Rumah sendiri',
                'keperluan_surat' => 'Pembukaan rekening bank',
            ],
            'documents' => [
                'ktp' => UploadedFile::fake()->create('ktp.txt', 20, 'text/plain'),
                'kk' => UploadedFile::fake()->image('kk.jpg'),
            ],
        ])->assertSessionHasErrors([
            'birth_date' => 'Tanggal lahir harus sebelum hari ini (bukan tanggal hari ini atau masa depan).',
            'documents.ktp',
        ]);

        $validPdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";

        $response = $this->post(route('pelayanan.surat.store', 'surat-keterangan-domisili'), [
            'applicant_name' => 'Siti Aminah',
            'nik' => '3216012304950001',
            'kk_number' => '3216012304950099',
            'birth_place' => 'Bekasi',
            'birth_date' => '1995-04-23',
            'gender' => 'P',
            'address' => 'Kp. Pisangan RT 002/003 Desa Satriamekar',
            'whatsapp_number' => '081234567890',
            'email' => 'siti@example.test',
            'purpose' => 'Persyaratan administrasi perbankan',
            'fields' => [
                'alamat_ktp' => 'Kp. Pisangan RT 002/003',
                'alamat_domisili' => 'Kp. Pisangan RT 002/003',
                'tinggal_sejak' => '2018-01-10',
                'status_tempat_tinggal' => 'Rumah sendiri',
                'keperluan_surat' => 'Pembukaan rekening bank',
            ],
            'documents' => [
                'ktp' => UploadedFile::fake()->image('ktp-siti.png', 640, 400),
                'kk' => UploadedFile::fake()->createWithContent('kk-siti.pdf', $validPdfContent),
            ],
        ]);

        $response->assertRedirect(route('pelayanan.surat.index'))
            ->assertSessionHas('success');

        $app = LetterApplication::query()->firstOrFail();
        $this->assertSame(LetterApplicationStatus::Submitted, $app->status);
        $this->assertSame('6281234567890', $app->whatsapp_number);
        $this->assertSame('3216********0001', $app->maskedNik());
        $this->assertNotSame('3216012304950001', $app->nik_encrypted);
        $this->assertSame('3216012304950001', Crypt::decryptString($app->nik_encrypted));
        $this->assertSame('3216012304950099', Crypt::decryptString($app->kk_encrypted));

        $docs = $app->documents()->with('mediaAsset')->get();
        $this->assertCount(2, $docs);
        foreach ($docs as $doc) {
            $this->assertSame('private', $doc->mediaAsset->storage_disk);
            Storage::disk('private')->assertExists($doc->mediaAsset->storage_path);
            Storage::disk('public')->assertMissing($doc->mediaAsset->storage_path);
        }
    }

    public function test_admin_can_approve_or_reject_with_reason_send_whatsapp_and_print_filled_template(): void
    {
        $this->post(route('pelayanan.surat.store', 'surat-keterangan-domisili'), [
            'applicant_name' => 'Budi <script>alert(1)</script> Santoso',
            'nik' => '3216021108904321',
            'kk_number' => '3216021108909876',
            'birth_place' => 'Bekasi',
            'birth_date' => '1990-08-11',
            'gender' => 'L',
            'address' => 'Jl. Raya Pisangan RT 001/002 Satriamekar',
            'whatsapp_number' => '081398765432',
            'purpose' => 'Keperluan domisili kerja',
            'fields' => [
                'alamat_ktp' => 'Jl. Raya Pisangan RT 001/002',
                'alamat_domisili' => 'Jl. Raya Pisangan RT 001/002',
                'tinggal_sejak' => '2020-02-01',
                'status_tempat_tinggal' => 'Kontrak/sewa',
                'keperluan_surat' => 'Administrasi kerja',
            ],
            'documents' => [
                'ktp' => UploadedFile::fake()->image('ktp-budi.jpg'),
                'kk' => UploadedFile::fake()->image('kk-budi.jpg'),
            ],
        ])->assertRedirect(route('pelayanan.surat.index'));

        $app = LetterApplication::query()->firstOrFail();
        /** @var LetterDocument $ktpDoc */
        $ktpDoc = $app->documents()->firstOrFail();

        // Operator Data memiliki letters.view + letters.verify: bisa cek berkas & minta perbaikan,
        // tetapi tetap dilarang memutus approve/reject/complete (letters.approve).
        $this->actingAs($this->operatorData, 'admin')
            ->get(route('admin.surat.index'))
            ->assertOk()
            ->assertSee($app->registration_number)
            ->assertDontSee('3216021108904321');

        $this->actingAs($this->operatorData, 'admin')
            ->post(route('admin.surat.process', $app), ['action' => 'approve'])
            ->assertForbidden();

        $this->actingAs($this->operatorData, 'admin')
            ->post(route('admin.surat.dokumen.verify', [$app, $ktpDoc]), [
                'verification_status' => 'valid',
            ])
            ->assertRedirect(route('admin.surat.show', $app));

        // Akun view-only (tanpa letters.verify / letters.approve) tidak melihat NIK/KK terdekripsi sama sekali
        $viewOnly = AdminUser::query()->create([
            'name' => 'Peninjau Surat',
            'username' => 'peninjau_surat',
            'email' => 'peninjau@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $viewOnly->givePermissionTo('letters.view');

        $this->actingAs($viewOnly, 'admin')
            ->get(route('admin.surat.show', $app))
            ->assertOk()
            ->assertSee('3216********4321')
            ->assertDontSee('3216021108904321');

        // Admin Desa bisa membuka NIK/KK lewat toggle, melihat pratinjau langsung, & mengunduh lampiran dari private storage
        $previewUrl = route('admin.surat.dokumen.preview', [$app, $ktpDoc]);

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $app))
            ->assertOk()
            ->assertSee($app->registration_number)
            ->assertSee('Pelayanan')
            ->assertSee('Pengajuan Surat')
            ->assertSee('Pemeriksaan')
            ->assertSee('3216********4321')
            ->assertSee('Tampilkan NIK &amp; KK', false)
            ->assertSee('3216021108904321')
            ->assertSee('Tindakan &amp; Keputusan', false)
            ->assertSee($previewUrl, false)
            ->assertSee('<span>Lihat</span>', false);

        $previewResponse = $this->actingAs($this->adminDesa, 'admin')
            ->get($previewUrl)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringStartsWith('inline;', strtolower((string) $previewResponse->headers->get('content-disposition')));
        $this->assertStringContainsString('no-store', strtolower((string) $previewResponse->headers->get('cache-control')));

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.dokumen.download', [$app, $ktpDoc]))
            ->assertOk();

        // Menolak tanpa alasan harus gagal validasi
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $app), [
                'action' => 'reject',
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        // Menolak dengan alasan resmi -> status Rejected (final) & menyiapkan pesan WA penolakan
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $app), [
                'action' => 'reject',
                'rejection_reason' => 'Foto KTP terpotong dan alamat tidak sesuai KTP.',
            ])
            ->assertRedirect(route('admin.surat.show', $app))
            ->assertSessionHas('wa_open_url');

        $app->refresh();
        $this->assertSame(LetterApplicationStatus::Rejected, $app->status);
        $this->assertSame('Foto KTP terpotong dan alamat tidak sesuai KTP.', $app->rejection_reason);

        // Status Ditolak tidak boleh lagi menampilkan tombol Setujui / Tolak atau bisa disetujui ulang
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $app))
            ->assertOk()
            ->assertSee('Keputusan bersifat final.')
            ->assertDontSee('Tindakan &amp; Keputusan', false)
            ->assertDontSee('Setujui &amp; Terbitkan Surat', false)
            ->assertDontSee('Tolak Pengajuan</div>', false);

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $app), ['action' => 'approve'])
            ->assertSessionHasErrors('action');

        // Pengajuan kedua: uji minta perbaikan -> tandai berkas lengkap -> approve (konfirmasi nomor & tanggal) -> selesai
        $this->post(route('pelayanan.surat.store', 'surat-keterangan-domisili'), [
            'applicant_name' => 'Rina <script>alert(1)</script> Kartika',
            'nik' => '3216021108915555',
            'kk_number' => '3216021108916666',
            'birth_place' => 'Bekasi',
            'birth_date' => '1991-03-15',
            'gender' => 'P',
            'address' => 'Jl. Raya Pisangan RT 003/004 Satriamekar',
            'whatsapp_number' => '081311223344',
            'purpose' => 'Keperluan domisili kerja',
            'fields' => [
                'alamat_ktp' => 'Jl. Raya Pisangan RT 003/004',
                'alamat_domisili' => 'Jl. Raya Pisangan RT 003/004',
                'tinggal_sejak' => '2021-06-01',
                'status_tempat_tinggal' => 'Rumah sendiri',
                'keperluan_surat' => 'Administrasi bank',
            ],
            'documents' => [
                'ktp' => UploadedFile::fake()->image('ktp-rina.jpg'),
                'kk' => UploadedFile::fake()->image('kk-rina.jpg'),
            ],
        ])->assertRedirect(route('pelayanan.surat.index'));

        $secondApp = LetterApplication::query()->where('whatsapp_number', '6281311223344')->firstOrFail();

        // Antrean mengutamakan status perlu diperiksa (Rina) di atas yang sudah ditolak (Budi)
        // dan filter antrean terakhir disimpan untuk tombol Kembali sticky header
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.index', ['status' => 'perlu_diperiksa']))
            ->assertOk()
            ->assertSee('Rina')
            ->assertDontSee('Budi');

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $secondApp))
            ->assertOk()
            ->assertSee('href="/admin/surat?status=perlu_diperiksa"', false)
            ->assertSee('aria-label="Antrean Surat"', false);

        // Pada surat yang sudah selesai/ditolak, muncul pintasan ke antrean perlu diperiksa berikutnya
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $app))
            ->assertOk()
            ->assertSee(route('admin.surat.show', $secondApp), false);

        $this->actingAs($this->operatorData, 'admin')
            ->post(route('admin.surat.process', $secondApp), [
                'action' => 'request_revision',
                'revision_note' => 'Mohon lampirkan foto KK yang tidak buram.',
            ])
            ->assertRedirect(route('admin.surat.show', $secondApp))
            ->assertSessionHas('wa_open_url');

        $this->assertSame(LetterApplicationStatus::RevisionRequested, $secondApp->fresh()->status);

        // Saat status Perlu Perbaikan, panel tindakan fokus pada perbaikan WA & konfirmasi perbaikan diterima
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $secondApp))
            ->assertOk()
            ->assertSee('Tindakan Perbaikan')
            ->assertSee('Tandai Perbaikan Diterima')
            ->assertDontSee('Setujui &amp; Terbitkan Surat', false);

        $this->actingAs($this->operatorData, 'admin')
            ->post(route('admin.surat.process', $secondApp), [
                'action' => 'mark_reviewed',
            ])
            ->assertRedirect(route('admin.surat.show', $secondApp));

        $this->assertSame(LetterApplicationStatus::UnderReview, $secondApp->fresh()->status);

        config()->set('desa.letters.whatsapp_driver', 'webhook_gateway');
        config()->set('desa.letters.whatsapp_endpoint', 'https://wa-gateway.example.test/send');
        config()->set('desa.letters.whatsapp_token', 'secret-token-test');
        Http::fake([
            'https://wa-gateway.example.test/send' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $secondApp), [
                'action' => 'approve',
                'official_letter_number' => '470/009/XII/2026',
                'issued_date' => '2026-12-10',
                'admin_note' => 'Silakan ambil surat di loket kantor desa hari Senin-Jumat.',
            ])
            ->assertRedirect(route('admin.surat.show', $secondApp))
            ->assertSessionHas('wa_open_url');

        $secondApp->refresh();
        $this->assertSame(LetterApplicationStatus::Approved, $secondApp->status);
        $this->assertSame('470/009/XII/2026', $secondApp->official_letter_number);
        $this->assertSame('2026-12-10', $secondApp->approved_at?->format('Y-m-d'));
        $this->assertSame('sent_gateway', $secondApp->wa_notification_status);
        $this->assertStringNotContainsString('<script>', (string) $secondApp->rendered_letter_html);
        $this->assertStringContainsString('&lt;script&gt;', (string) $secondApp->rendered_letter_html);
        $this->assertStringContainsString('Jl. Raya Pisangan RT 003/004', (string) $secondApp->rendered_letter_html);

        Http::assertSent(fn ($req) => $req['to'] === '6281311223344'
            && str_contains((string) $req['message'], 'DISETUJUI')
            && str_contains((string) $req['message'], '470/009/XII/2026'));

        // Setelah disetujui, halaman detail tidak lagi menampilkan tombol Setujui / Tolak
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $secondApp))
            ->assertOk()
            ->assertSee('Kirim Kabar &amp; Cetak', false)
            ->assertSee('Tandai Selesai (Sudah Diambil)')
            ->assertDontSee('Tindakan &amp; Keputusan', false)
            ->assertDontSee('Setujui &amp; Terbitkan Surat', false);

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $secondApp), ['action' => 'approve'])
            ->assertSessionHasErrors('action');

        // Cetak surat menampilkan template resmi & peringatan bila masih ada data contoh penandatangan
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.cetak', $secondApp))
            ->assertOk()
            ->assertSee('470/009/XII/2026')
            ->assertSee('Jl. Raya Pisangan RT 003/004')
            ->assertSee('Periksa Data Sebelum Dipakai Sungguhan');

        // Tandai selesai setelah surat diambil warga
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.surat.process', $secondApp), [
                'action' => 'complete',
                'admin_note' => 'Diambil langsung oleh Rina Kartika.',
            ])
            ->assertRedirect(route('admin.surat.show', $secondApp));

        $secondApp->refresh();
        $this->assertSame(LetterApplicationStatus::Completed, $secondApp->status);
        $this->assertNotNull($secondApp->completed_at);

        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.surat.show', $secondApp))
            ->assertOk()
            ->assertSee('Arsip Selesai')
            ->assertDontSee('Tandai Selesai (Sudah Diambil)');
    }

    public function test_special_verification_repeater_and_template_update_and_module_toggle(): void
    {
        $this->post(route('pelayanan.surat.store', 'surat-keterangan-ahli-waris'), [
            'applicant_name' => 'Ahmad Fauzi',
            'nik' => '3216030101850007',
            'kk_number' => '3216030101850008',
            'birth_place' => 'Bekasi',
            'birth_date' => '1985-01-01',
            'gender' => 'L',
            'address' => 'Kp. Tambun RT 004/001 Satriamekar',
            'whatsapp_number' => '6281222333444',
            'purpose' => 'Pengurusan administrasi waris keluarga',
            'fields' => [
                'nama_pewaris' => 'H. Abdul Karim',
                'nik_pewaris' => '3216030101500001',
                'ttl_pewaris' => 'Bekasi, 01-01-1950',
                'tanggal_meninggal' => '2025-05-10',
                'alamat_terakhir_pewaris' => 'Kp. Tambun RT 004/001',
                'nama_ahli_waris_pertama' => 'Ahmad Fauzi',
                'nik_ahli_waris_pertama' => '3216030101850007',
                'hubungan_pewaris' => 'Anak kandung',
                'daftar_ahli_waris' => [
                    ['nama' => 'Ahmad Fauzi', 'nik' => '3216030101850007', 'hubungan' => 'Anak kandung', 'alamat' => 'Kp. Tambun RT 004/001'],
                    ['nama' => 'Dewi Sartika', 'nik' => '3216030202880002', 'hubungan' => 'Anak kandung', 'alamat' => 'Kp. Pisangan RT 002/003'],
                ],
                'tujuan_surat' => 'Pengurusan balik nama aset keluarga',
            ],
            'documents' => [
                'ktp_ahli_waris' => UploadedFile::fake()->createWithContent('ktp-waris.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n"),
                'kk_pewaris' => UploadedFile::fake()->image('kk-pewaris.jpg'),
                'surat_kematian' => UploadedFile::fake()->image('kematian.jpg'),
            ],
        ])->assertRedirect(route('pelayanan.surat.index'));

        $ahliWaris = LetterApplication::query()->whereHas('letterType', fn ($q) => $q->where('code', 'SKAW'))->firstOrFail();

        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.surat.process', $ahliWaris), [
                'action' => 'approve',
            ])
            ->assertRedirect(route('admin.surat.show', $ahliWaris));

        $ahliWaris->refresh();
        $this->assertStringContainsString('Dewi Sartika', (string) $ahliWaris->rendered_letter_html);

        // Editor updates a letter template
        $skdType = LetterType::query()->where('code', 'SKD')->firstOrFail();
        $this->actingAs($this->editor, 'admin')
            ->put(route('admin.surat.templates.update', $skdType), [
                'name' => 'Template SKD Revisi',
                'numbering_format' => '470/{seq}/{roman_month}/{year}',
                'subject_line' => 'SURAT KETERANGAN DOMISILI WARGA',
                'opening_text' => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya:',
                'body_html' => '<p>Warga <strong>{{pemohon.nama}}</strong> benar berdomisili di {{data.alamat_domisili}}.</p>',
                'closing_note' => 'Demikian keterangan ini dibuat untuk digunakan sebagaimana mestinya.',
                'signatory_title' => 'Kepala Desa Satriamekar',
            ])
            ->assertRedirect(route('admin.surat.templates.edit', $skdType));

        $this->assertSame('SURAT KETERANGAN DOMISILI WARGA', $skdType->fresh()->activeTemplate->subject_line);

        // Super Admin disables module_letter_submission_enabled via /admin/pengaturan
        $superAdmin = AdminUser::query()->create([
            'name' => 'Super Admin Test',
            'username' => 'superadmin_surat',
            'email' => 'superadmin-surat@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin, 'admin')
            ->put(route('admin.pengaturan.update'), [
                'module_letter_submission_enabled' => '0',
                'footer_copyright_year' => 2026,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertFalse(SiteSetting::isEnabled('module_letter_submission_enabled', true));

        auth('admin')->logout();
        $this->get(route('pelayanan.surat.index'))->assertNotFound();
        $this->assertDatabaseCount('letter_applications', 1);
    }
}
