<?php

namespace Database\Seeders;

use App\Models\LetterRequirement;
use App\Models\LetterTemplate;
use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterMasterSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->definitions() as $index => $def) {
            $type = LetterType::query()->updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'short_name' => $def['short_name'],
                    'category' => $def['category'],
                    'description' => $def['description'],
                    'is_priority' => $def['is_priority'],
                    'requires_special_verification' => $def['requires_special_verification'],
                    'supports_digital_signature' => $def['supports_digital_signature'],
                    'form_schema_json' => $def['fields'],
                    'legal_notice' => $def['legal_notice'],
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );

            $requirementCodes = [];
            foreach ($def['requirements'] as $reqIndex => $req) {
                $requirementCodes[] = $req['code'];
                LetterRequirement::query()->updateOrCreate(
                    ['letter_type_id' => $type->id, 'code' => $req['code']],
                    [
                        'label' => $req['label'],
                        'description' => $req['description'] ?? null,
                        'is_required' => $req['is_required'],
                        'accepted_mimes' => $req['accepted_mimes'] ?? 'application/pdf,image/jpeg,image/png',
                        'max_size_kb' => $req['max_size_kb'] ?? 5120,
                        'sort_order' => ($reqIndex + 1) * 10,
                    ]
                );
            }

            LetterRequirement::query()
                ->where('letter_type_id', $type->id)
                ->whereNotIn('code', $requirementCodes)
                ->delete();

            LetterTemplate::query()->updateOrCreate(
                ['code' => $def['template']['code']],
                [
                    'letter_type_id' => $type->id,
                    'name' => $def['template']['name'],
                    'numbering_format' => $def['template']['numbering_format'],
                    'subject_line' => $def['template']['subject_line'],
                    'body_html' => $def['template']['body_html'],
                    'closing_note' => $def['template']['closing_note'],
                    'signatory_title' => $def['template']['signatory_title'],
                    'version' => 1,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function definitions(): array
    {
        return [
            [
                'code' => 'SKD',
                'slug' => 'surat-keterangan-domisili',
                'name' => 'Surat Keterangan Domisili',
                'short_name' => 'Domisili',
                'category' => 'Kependudukan & Tempat Tinggal',
                'description' => 'Surat keterangan resmi mengenai tempat tinggal atau domisili warga saat ini di wilayah Desa Satriamekar.',
                'is_priority' => true,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'Pemohon wajib memastikan alamat KTP dan alamat domisili sekarang diisi sesuai kondisi tempat tinggal sebenarnya.',
                'fields' => [
                    ['key' => 'alamat_ktp', 'label' => 'Alamat Sesuai KTP', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'address'],
                    ['key' => 'alamat_domisili', 'label' => 'Alamat Domisili Sekarang', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'address'],
                    ['key' => 'tinggal_sejak', 'label' => 'Tinggal di Alamat Tersebut Sejak', 'type' => 'date', 'required' => true],
                    ['key' => 'status_tempat_tinggal', 'label' => 'Status Tempat Tinggal', 'type' => 'select', 'required' => true, 'options' => ['Rumah sendiri', 'Kontrak/sewa', 'Menumpang keluarga', 'Rumah orang tua', 'Lainnya']],
                    ['key' => 'keperluan_surat', 'label' => 'Keperluan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'description' => 'Foto atau pindaian KTP asli yang terbaca jelas.', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'description' => 'Foto atau pindaian KK terbaru.', 'is_required' => true],
                    ['code' => 'pengantar_rtrw', 'label' => 'Surat Pengantar RT/RW', 'description' => 'Unggah bila diwajibkan oleh SOP RT/RW setempat.', 'is_required' => false],
                    ['code' => 'bukti_domisili', 'label' => 'Bukti Pendukung Domisili', 'description' => 'Misalnya surat kontrak, rekening listrik/air, atau keterangan pemilik rumah bila diperlukan.', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKD',
                    'name' => 'Template Surat Keterangan Domisili',
                    'numbering_format' => '470/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN DOMISILI',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, Kecamatan {{desa.subdistrict_name}}, {{desa.regency_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Lengkap</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK</td><td>: {{pemohon.nik}}</td></tr>'
                        .'<tr><td>Nomor KK</td><td>: {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Tempat, Tanggal Lahir</td><td>: {{pemohon.ttl}}</td></tr>'
                        .'<tr><td>Jenis Kelamin</td><td>: {{pemohon.jenis_kelamin}}</td></tr>'
                        .'<tr><td>Alamat Sesuai KTP</td><td>: {{data.alamat_ktp}}</td></tr>'
                        .'<tr><td>Alamat Domisili Sekarang</td><td>: {{data.alamat_domisili}}</td></tr>'
                        .'<tr><td>Tinggal Sejak / Status</td><td>: {{data.tinggal_sejak}} ({{data.status_tempat_tinggal}})</td></tr>'
                        .'<tr><td>Keperluan</td><td>: {{data.keperluan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Berdasarkan keterangan dan berkas yang diajukan, yang bersangkutan benar berdomisili pada alamat tersebut di atas.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Domisili ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKTM',
                'slug' => 'surat-keterangan-tidak-mampu',
                'name' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'short_name' => 'SKTM',
                'category' => 'Kesejahteraan & Sosial',
                'description' => 'Surat keterangan kondisi ekonomi keluarga untuk keperluan pendidikan/beasiswa, layanan kesehatan, bantuan sosial, atau administrasi terkait.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'SKTM tidak otomatis menjadikan seseorang penerima bantuan sosial. Kelayakan tetap diverifikasi sesuai ketentuan program terkait.',
                'fields' => [
                    ['key' => 'jumlah_anggota_keluarga', 'label' => 'Jumlah Anggota Keluarga (Orang)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 30],
                    ['key' => 'pekerjaan_kepala_keluarga', 'label' => 'Pekerjaan Kepala Keluarga', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'penghasilan_per_bulan', 'label' => 'Perkiraan Penghasilan per Bulan (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100000000],
                    ['key' => 'kondisi_tempat_tinggal', 'label' => 'Kondisi Tempat Tinggal', 'type' => 'select', 'required' => true, 'options' => ['Rumah sederhana milik sendiri', 'Menumpang keluarga', 'Kontrak/sewa sederhana', 'Rumah tidak layak huni', 'Lainnya']],
                    ['key' => 'keperluan_sktm', 'label' => 'Keperluan SKTM', 'type' => 'select', 'required' => true, 'options' => ['Pendidikan/beasiswa', 'Kesehatan', 'Bantuan sosial', 'Administrasi lainnya']],
                    ['key' => 'nama_pihak_membutuhkan', 'label' => 'Nama Pihak yang Membutuhkan SKTM', 'type' => 'text', 'required' => true, 'max' => 120, 'autofill' => 'applicant_name'],
                    ['key' => 'keterangan_tambahan', 'label' => 'Keterangan Tambahan', 'type' => 'textarea', 'required' => false, 'max' => 600],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => true],
                    ['code' => 'pengantar_rtrw', 'label' => 'Surat Pengantar RT/RW', 'description' => 'Bila diwajibkan oleh ketentuan setempat.', 'is_required' => false],
                    ['code' => 'dokumen_tujuan', 'label' => 'Dokumen Pendukung Sesuai Tujuan', 'description' => 'Misalnya surat keterangan sekolah/kampus atau dokumen layanan kesehatan.', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKTM',
                    'name' => 'Template Surat Keterangan Tidak Mampu',
                    'numbering_format' => '401/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN TIDAK MAMPU',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, Kecamatan {{desa.subdistrict_name}}, {{desa.regency_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Pemohon</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{pemohon.nik}} / {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Alamat</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Pekerjaan Kepala Keluarga</td><td>: {{data.pekerjaan_kepala_keluarga}}</td></tr>'
                        .'<tr><td>Jumlah Anggota Keluarga</td><td>: {{data.jumlah_anggota_keluarga}} orang</td></tr>'
                        .'<tr><td>Kondisi Tempat Tinggal</td><td>: {{data.kondisi_tempat_tinggal}}</td></tr>'
                        .'<tr><td>Nama Pihak Terkait</td><td>: {{data.nama_pihak_membutuhkan}}</td></tr>'
                        .'<tr><td>Keperluan</td><td>: {{data.keperluan_sktm}} — {{surat.keperluan}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Berdasarkan keterangan keluarga dan pemeriksaan dokumen, keluarga tersebut tergolong keluarga kurang mampu untuk keperluan tersebut di atas. Catatan: surat keterangan ini tidak otomatis menetapkan status penerima bantuan sosial tertentu.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Tidak Mampu ini diterbitkan untuk dipergunakan sesuai keperluan yang tercantum.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKU',
                'slug' => 'surat-keterangan-usaha',
                'name' => 'Surat Keterangan Usaha (SKU)',
                'short_name' => 'SKU / UMKM',
                'category' => 'Usaha & Ekonomi',
                'description' => 'Surat keterangan keberadaan dan aktivitas usaha warga untuk keperluan permodalan, kemitraan UMKM, maupun administrasi terkait.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'Surat Keterangan Usaha diterbitkan berdasarkan verifikasi usaha yang benar-benar berjalan di wilayah Desa Satriamekar.',
                'fields' => [
                    ['key' => 'nama_usaha', 'label' => 'Nama Usaha', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'jenis_usaha', 'label' => 'Jenis / Bidang Usaha', 'type' => 'select', 'required' => true, 'options' => ['Perdagangan', 'Makanan dan minuman', 'Pertanian', 'Peternakan', 'Jasa', 'Kerajinan/UMKM', 'Lainnya']],
                    ['key' => 'alamat_usaha', 'label' => 'Alamat Lokasi Usaha', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'address'],
                    ['key' => 'tahun_mulai_usaha', 'label' => 'Tahun Mulai Usaha', 'type' => 'number', 'required' => true, 'min' => 1950, 'max' => 2100],
                    ['key' => 'status_kepemilikan_usaha', 'label' => 'Status Kepemilikan Usaha', 'type' => 'select', 'required' => true, 'options' => ['Milik sendiri', 'Usaha keluarga', 'Kerja sama/kemitraan', 'Sewa tempat']],
                    ['key' => 'perkiraan_omzet', 'label' => 'Perkiraan Omzet per Bulan (Rp, Opsional)', 'type' => 'number', 'required' => false, 'min' => 0, 'max' => 1000000000],
                    ['key' => 'keperluan_surat', 'label' => 'Keperluan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemilik Usaha', 'is_required' => true],
                    ['code' => 'foto_usaha', 'label' => 'Foto Tempat Usaha atau Bukti Kegiatan Usaha', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'description' => 'Unggah jika diperlukan.', 'is_required' => false],
                    ['code' => 'pengantar_rtrw', 'label' => 'Surat Pengantar RT/RW', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKU',
                    'name' => 'Template Surat Keterangan Usaha',
                    'numbering_format' => '517/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN USAHA',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, Kecamatan {{desa.subdistrict_name}}, {{desa.regency_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Pemilik Usaha</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{pemohon.nik}} / {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Alamat Pemilik</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Nama Usaha</td><td>: <strong>{{data.nama_usaha}}</strong></td></tr>'
                        .'<tr><td>Jenis Usaha</td><td>: {{data.jenis_usaha}} ({{data.status_kepemilikan_usaha}})</td></tr>'
                        .'<tr><td>Alamat Usaha</td><td>: {{data.alamat_usaha}}</td></tr>'
                        .'<tr><td>Tahun Mulai Usaha</td><td>: {{data.tahun_mulai_usaha}}</td></tr>'
                        .'<tr><td>Keperluan Surat</td><td>: {{data.keperluan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Berdasarkan pemeriksaan dokumen dan keterangan pemohon, usaha tersebut di atas benar dijalankan oleh yang bersangkutan.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Usaha ini diberikan untuk dapat dipergunakan sebagaimana mestinya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKP',
                'slug' => 'surat-keterangan-penghasilan',
                'name' => 'Surat Keterangan Penghasilan',
                'short_name' => 'Penghasilan',
                'category' => 'Usaha & Ekonomi',
                'description' => 'Surat keterangan perkiraan penghasilan bulanan bagi pekerja formal maupun pekerja informal/wiraswasta sesuai verifikasi desa.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'Desa memverifikasi keterangan penghasilan secara proporsional. Pekerja informal tidak diwajibkan melampirkan slip gaji apabila memang tidak memilikinya.',
                'fields' => [
                    ['key' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nama_tempat_kerja', 'label' => 'Nama Tempat Bekerja / Usaha', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'jabatan', 'label' => 'Jabatan / Jenis Pekerjaan', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'penghasilan_per_bulan', 'label' => 'Penghasilan per Bulan (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 500000000],
                    ['key' => 'sumber_penghasilan', 'label' => 'Sumber Penghasilan', 'type' => 'select', 'required' => true, 'options' => ['Pegawai swasta', 'PNS/PPPK', 'Wiraswasta', 'Petani/peternak', 'Buruh', 'Pekerja lepas', 'Tidak memiliki penghasilan tetap', 'Lainnya']],
                    ['key' => 'keperluan_surat', 'label' => 'Keperluan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                    ['key' => 'keterangan_tambahan', 'label' => 'Keterangan Tambahan', 'type' => 'textarea', 'required' => false, 'max' => 600],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => false],
                    ['code' => 'slip_gaji', 'label' => 'Slip Gaji / Surat Keterangan Kerja', 'description' => 'Opsional — unggah hanya jika tersedia/relevan dengan jenis pekerjaan.', 'is_required' => false],
                    ['code' => 'bukti_lain', 'label' => 'Bukti Pendukung Penghasilan Lainnya', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKP',
                    'name' => 'Template Surat Keterangan Penghasilan',
                    'numbering_format' => '474/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN PENGHASILAN',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Pemohon</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK</td><td>: {{pemohon.nik}}</td></tr>'
                        .'<tr><td>Alamat</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Pekerjaan / Jabatan</td><td>: {{data.pekerjaan}} ({{data.jabatan}})</td></tr>'
                        .'<tr><td>Tempat Bekerja / Usaha</td><td>: {{data.nama_tempat_kerja}}</td></tr>'
                        .'<tr><td>Sumber Penghasilan</td><td>: {{data.sumber_penghasilan}}</td></tr>'
                        .'<tr><td>Perkiraan Penghasilan / Bulan</td><td>: Rp {{data.penghasilan_per_bulan}}</td></tr>'
                        .'<tr><td>Keperluan</td><td>: {{data.keperluan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Keterangan penghasilan tersebut dicatat berdasarkan pernyataan dan dokumen pendukung yang diverifikasi oleh Pemerintah Desa.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Penghasilan ini dibuat untuk dipergunakan seperlunya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKBM',
                'slug' => 'surat-keterangan-belum-menikah',
                'name' => 'Surat Keterangan Belum Menikah',
                'short_name' => 'Belum Menikah',
                'category' => 'Status Sipil & Nikah',
                'description' => 'Surat keterangan status perkawinan warga sesuai data KTP/KK untuk keperluan melamar pekerjaan, beasiswa, atau administrasi lainnya.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'Status perkawinan dibedakan secara tegas antara Belum pernah menikah, Cerai hidup, dan Cerai mati sesuai dokumen kependudukan.',
                'fields' => [
                    ['key' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'status_perkawinan', 'label' => 'Status Perkawinan Sebenarnya', 'type' => 'select', 'required' => true, 'options' => ['Belum pernah menikah', 'Cerai hidup', 'Cerai mati']],
                    ['key' => 'keperluan_surat', 'label' => 'Keperluan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => true],
                    ['code' => 'pengantar_rtrw', 'label' => 'Surat Pengantar RT/RW', 'is_required' => false],
                    ['code' => 'bukti_status', 'label' => 'Dokumen Pendukung Status Perkawinan', 'description' => 'Misalnya akta cerai/kematian pasangan jika status cerai hidup/mati.', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKBM',
                    'name' => 'Template Surat Keterangan Belum Menikah',
                    'numbering_format' => '474.2/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN STATUS PERKAWINAN',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Lengkap</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{pemohon.nik}} / {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Tempat, Tanggal Lahir</td><td>: {{pemohon.ttl}}</td></tr>'
                        .'<tr><td>Jenis Kelamin</td><td>: {{pemohon.jenis_kelamin}}</td></tr>'
                        .'<tr><td>Pekerjaan</td><td>: {{data.pekerjaan}}</td></tr>'
                        .'<tr><td>Alamat</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Status Perkawinan</td><td>: <strong>{{data.status_perkawinan}}</strong></td></tr>'
                        .'<tr><td>Keperluan</td><td>: {{data.keperluan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Berdasarkan dokumen kependudukan dan pengantar setempat, status perkawinan yang bersangkutan sampai surat ini dibuat adalah sebagaimana tercatat di atas.</p>',
                    'closing_note' => 'Demikian surat keterangan ini diterbitkan untuk dipergunakan sebagaimana mestinya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKL',
                'slug' => 'surat-keterangan-kelahiran',
                'name' => 'Surat Keterangan Kelahiran',
                'short_name' => 'Kelahiran',
                'category' => 'Peristiwa Kependudukan',
                'description' => 'Surat keterangan kelahiran tingkat desa sebagai dokumen pengantar pencatatan kelahiran menuju Disdukcapil.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => false,
                'legal_notice' => 'Surat Keterangan Kelahiran dari desa berbeda dengan Akta Kelahiran. Penerbitan Akta Kelahiran dilakukan oleh Disdukcapil.',
                'fields' => [
                    ['key' => 'nama_bayi', 'label' => 'Nama Lengkap Bayi', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'jenis_kelamin_bayi', 'label' => 'Jenis Kelamin Bayi', 'type' => 'select', 'required' => true, 'options' => ['Laki-laki', 'Perempuan']],
                    ['key' => 'tempat_kelahiran', 'label' => 'Tempat Kelahiran (Kota/Kabupaten)', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'waktu_kelahiran', 'label' => 'Tanggal & Waktu Kelahiran', 'type' => 'datetime-local', 'required' => true],
                    ['key' => 'nama_ibu', 'label' => 'Nama Lengkap Ibu', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_ibu', 'label' => 'NIK Ibu (16 Digit)', 'type' => 'nik', 'required' => true, 'sensitive' => true],
                    ['key' => 'nama_ayah', 'label' => 'Nama Lengkap Ayah', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_ayah', 'label' => 'NIK Ayah (16 Digit)', 'type' => 'nik', 'required' => true, 'sensitive' => true],
                    ['key' => 'alamat_orang_tua', 'label' => 'Alamat Orang Tua', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'address'],
                    ['key' => 'nama_penolong_kelahiran', 'label' => 'Nama Penolong Kelahiran', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'fasilitas_kelahiran', 'label' => 'Tempat / Fasilitas Kelahiran', 'type' => 'text', 'required' => true, 'max' => 150],
                ],
                'requirements' => [
                    ['code' => 'ktp_ortu', 'label' => 'KTP Ayah & Ibu', 'description' => 'Gabungkan dalam 1 file PDF atau foto yang terbaca jelas.', 'is_required' => true],
                    ['code' => 'kk_ortu', 'label' => 'Kartu Keluarga (KK) Orang Tua', 'is_required' => true],
                    ['code' => 'ket_lahir_medis', 'label' => 'Surat Keterangan Lahir Bidan / Dokter / RS / Penolong', 'is_required' => true],
                    ['code' => 'buku_nikah', 'label' => 'Dokumen Perkawinan Orang Tua', 'description' => 'Unggah bila diperlukan untuk proses pengurusan lanjutan.', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKL',
                    'name' => 'Template Surat Keterangan Kelahiran',
                    'numbering_format' => '474.1/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN KELAHIRAN',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, menerangkan bahwa telah lahir seorang anak:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Bayi</td><td>: <strong>{{data.nama_bayi}}</strong></td></tr>'
                        .'<tr><td>Jenis Kelamin</td><td>: {{data.jenis_kelamin_bayi}}</td></tr>'
                        .'<tr><td>Tempat, Tanggal &amp; Waktu Lahir</td><td>: {{data.tempat_kelahiran}}, {{data.waktu_kelahiran}}</td></tr>'
                        .'<tr><td>Fasilitas / Penolong Kelahiran</td><td>: {{data.fasilitas_kelahiran}} ({{data.nama_penolong_kelahiran}})</td></tr>'
                        .'<tr><td>Nama Ibu / NIK</td><td>: {{data.nama_ibu}} / {{data.nik_ibu}}</td></tr>'
                        .'<tr><td>Nama Ayah / NIK</td><td>: {{data.nama_ayah}} / {{data.nik_ayah}}</td></tr>'
                        .'<tr><td>Alamat Orang Tua</td><td>: {{data.alamat_orang_tua}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Surat keterangan tingkat desa ini diterbitkan sebagai pengantar administrasi pencatatan kelahiran menuju instansi berwenang (Disdukcapil).</p>',
                    'closing_note' => 'Demikian Surat Keterangan Kelahiran ini dibuat dengan sebenarnya berdasarkan laporan pelapor ({{pemohon.nama}}).',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKM',
                'slug' => 'surat-keterangan-kematian',
                'name' => 'Surat Keterangan Kematian',
                'short_name' => 'Kematian',
                'category' => 'Peristiwa Kependudukan',
                'description' => 'Surat keterangan peristiwa kematian warga di wilayah desa sebagai pengantar penerbitan Akta Kematian dan administrasi ahli waris.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => false,
                'legal_notice' => 'Bila kematian terjadi di rumah, verifikasi mengikuti ketentuan desa setempat. Surat dokter tidak menjadi syarat tunggal mutlak pada seluruh kondisi.',
                'fields' => [
                    ['key' => 'nama_almarhum', 'label' => 'Nama Lengkap Almarhum/Almarhumah', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_almarhum', 'label' => 'NIK Almarhum/Almarhumah', 'type' => 'nik', 'required' => false, 'sensitive' => true],
                    ['key' => 'kk_almarhum', 'label' => 'Nomor KK Almarhum/Almarhumah', 'type' => 'kk', 'required' => true, 'sensitive' => true],
                    ['key' => 'ttl_almarhum', 'label' => 'Tempat, Tanggal Lahir Almarhum', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'jenis_kelamin_almarhum', 'label' => 'Jenis Kelamin Almarhum', 'type' => 'select', 'required' => true, 'options' => ['Laki-laki', 'Perempuan']],
                    ['key' => 'alamat_terakhir', 'label' => 'Alamat Terakhir Almarhum', 'type' => 'text', 'required' => true, 'max' => 300],
                    ['key' => 'tanggal_meninggal', 'label' => 'Hari & Tanggal Meninggal', 'type' => 'date', 'required' => true],
                    ['key' => 'tempat_meninggal', 'label' => 'Tempat Meninggal', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'penyebab_kematian', 'label' => 'Penyebab Kematian (Opsional)', 'type' => 'text', 'required' => false, 'max' => 200],
                    ['key' => 'nama_pelapor', 'label' => 'Nama Pelapor', 'type' => 'text', 'required' => true, 'max' => 120, 'autofill' => 'applicant_name'],
                    ['key' => 'hubungan_pelapor', 'label' => 'Hubungan Pelapor dengan Almarhum', 'type' => 'select', 'required' => true, 'options' => ['Anak', 'Suami/istri', 'Orang tua', 'Saudara', 'Kerabat', 'Lainnya']],
                    ['key' => 'whatsapp_pelapor', 'label' => 'Nomor WhatsApp Pelapor', 'type' => 'text', 'required' => true, 'max' => 24, 'autofill' => 'whatsapp_number'],
                ],
                'requirements' => [
                    ['code' => 'ktp_pelapor', 'label' => 'KTP Pelapor', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => true],
                    ['code' => 'ktp_almarhum', 'label' => 'KTP / Identitas Almarhum (Jika Tersedia)', 'is_required' => false],
                    ['code' => 'ket_kematian_medis', 'label' => 'Surat Kematian Faskes / Dokter (Jika Tersedia)', 'description' => 'Opsional bila meninggal di rumah; verifikasi dilakukan oleh petugas/RT setempat.', 'is_required' => false],
                    ['code' => 'pendukung_lain', 'label' => 'Dokumen Pendukung Lainnya', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKM',
                    'name' => 'Template Surat Keterangan Kematian',
                    'numbering_format' => '474.3/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN KEMATIAN',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Almarhum/Almarhumah</td><td>: <strong>{{data.nama_almarhum}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{data.nik_almarhum}} / {{data.kk_almarhum}}</td></tr>'
                        .'<tr><td>Tempat, Tanggal Lahir</td><td>: {{data.ttl_almarhum}} ({{data.jenis_kelamin_almarhum}})</td></tr>'
                        .'<tr><td>Alamat Terakhir</td><td>: {{data.alamat_terakhir}}</td></tr>'
                        .'<tr><td>Tanggal Meninggal</td><td>: {{data.tanggal_meninggal}}</td></tr>'
                        .'<tr><td>Tempat / Sebab Kematian</td><td>: {{data.tempat_meninggal}} ({{data.penyebab_kematian}})</td></tr>'
                        .'<tr><td>Pelapor / Hubungan</td><td>: {{data.nama_pelapor}} ({{data.hubungan_pelapor}})</td></tr>'
                        .'</tbody></table>'
                        .'<p>Benar bahwa yang bersangkutan telah meninggal dunia sesuai laporan pelapor dan verifikasi wilayah setempat.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Kematian ini diterbitkan untuk keperluan pencatatan sipil dan administrasi keluarga.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SPN',
                'slug' => 'surat-pengantar-nikah',
                'name' => 'Surat Pengantar Nikah (Model N1)',
                'short_name' => 'Pengantar Nikah',
                'category' => 'Status Sipil & Nikah',
                'description' => 'Formulir pengantar administrasi pencatatan perkawinan (Model N1) dari Pemerintah Desa menuju KUA Kecamatan.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => false,
                'legal_notice' => 'Persyaratan pencatatan nikah mengikuti ketentuan Kementerian Agama / KUA tujuan dan model N1 yang berlaku.',
                'fields' => [
                    ['key' => 'nama_pria', 'label' => 'Nama Calon Pengantin Pria', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_pria', 'label' => 'NIK Calon Pengantin Pria', 'type' => 'nik', 'required' => true, 'sensitive' => true],
                    ['key' => 'ttl_pria', 'label' => 'Tempat, Tanggal Lahir Pria', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'pekerjaan_pria', 'label' => 'Pekerjaan Pria', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'alamat_pria', 'label' => 'Alamat Lengkap Pria', 'type' => 'text', 'required' => true, 'max' => 300],
                    ['key' => 'nama_ayah_pria', 'label' => 'Nama Ayah Pria', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nama_ibu_pria', 'label' => 'Nama Ibu Pria', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nama_wanita', 'label' => 'Nama Calon Pengantin Wanita', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_wanita', 'label' => 'NIK Calon Pengantin Wanita', 'type' => 'nik', 'required' => true, 'sensitive' => true],
                    ['key' => 'ttl_wanita', 'label' => 'Tempat, Tanggal Lahir Wanita', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'pekerjaan_wanita', 'label' => 'Pekerjaan Wanita', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'alamat_wanita', 'label' => 'Alamat Lengkap Wanita', 'type' => 'text', 'required' => true, 'max' => 300],
                    ['key' => 'nama_ayah_wanita', 'label' => 'Nama Ayah Wanita', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nama_ibu_wanita', 'label' => 'Nama Ibu Wanita', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'rencana_tanggal_nikah', 'label' => 'Rencana Tanggal Pernikahan', 'type' => 'date', 'required' => true],
                    ['key' => 'lokasi_pernikahan', 'label' => 'Lokasi Pernikahan', 'type' => 'text', 'required' => true, 'max' => 250],
                    ['key' => 'kua_tujuan', 'label' => 'KUA Tempat Pendaftaran', 'type' => 'text', 'required' => true, 'max' => 150],
                ],
                'requirements' => [
                    ['code' => 'ktp_calon', 'label' => 'KTP Calon Pengantin Pria & Wanita', 'is_required' => true],
                    ['code' => 'kk_calon', 'label' => 'KK Calon Pengantin Masing-Masing', 'is_required' => true],
                    ['code' => 'pasfoto', 'label' => 'Pasfoto Sesuai Ketentuan KUA', 'is_required' => true],
                    ['code' => 'akta_lahir', 'label' => 'Akta Kelahiran / Identitas Pendukung', 'is_required' => false],
                    ['code' => 'status_nikah', 'label' => 'Dokumen Status Perkawinan Sebelumnya (Jika Pernah Menikah)', 'is_required' => false],
                    ['code' => 'syarat_kua', 'label' => 'Dokumen Tambahan Sesuai Persyaratan KUA', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SPN',
                    'name' => 'Template Surat Pengantar Nikah (Model N1)',
                    'numbering_format' => '474.2/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT PENGANTAR PERKAWINAN (MODEL N1)',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, memberikan pengantar pencatatan nikah kepada KUA {{data.kua_tujuan}} untuk rencana pernikahan pada {{data.rencana_tanggal_nikah}} bertempat di {{data.lokasi_pernikahan}}:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Calon Pengantin Pria</td><td>: <strong>{{data.nama_pria}}</strong> (NIK: {{data.nik_pria}})</td></tr>'
                        .'<tr><td>TTL / Pekerjaan Pria</td><td>: {{data.ttl_pria}} / {{data.pekerjaan_pria}}</td></tr>'
                        .'<tr><td>Alamat / Orang Tua Pria</td><td>: {{data.alamat_pria}} (Ayah: {{data.nama_ayah_pria}}, Ibu: {{data.nama_ibu_pria}})</td></tr>'
                        .'<tr><td>Calon Pengantin Wanita</td><td>: <strong>{{data.nama_wanita}}</strong> (NIK: {{data.nik_wanita}})</td></tr>'
                        .'<tr><td>TTL / Pekerjaan Wanita</td><td>: {{data.ttl_wanita}} / {{data.pekerjaan_wanita}}</td></tr>'
                        .'<tr><td>Alamat / Orang Tua Wanita</td><td>: {{data.alamat_wanita}} (Ayah: {{data.nama_ayah_wanita}}, Ibu: {{data.nama_ibu_wanita}})</td></tr>'
                        .'</tbody></table>',
                    'closing_note' => 'Demikian Surat Pengantar Perkawinan ini dibuat sebagai pengantar resmi sesuai ketentuan Kementerian Agama.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKAW',
                'slug' => 'surat-keterangan-ahli-waris',
                'name' => 'Surat Keterangan Ahli Waris',
                'short_name' => 'Ahli Waris',
                'category' => 'Verifikasi Khusus & Pertanahan',
                'description' => 'Pengajuan surat keterangan hubungan ahli waris dengan verifikasi berkas berjenjang dan pencatatan daftar seluruh ahli waris.',
                'is_priority' => false,
                'requires_special_verification' => true,
                'supports_digital_signature' => false,
                'legal_notice' => 'Memerlukan verifikasi khusus dan kelengkapan seluruh ahli waris. Surat tidak diterbitkan otomatis hanya berdasarkan daftar isian pemohon.',
                'fields' => [
                    ['key' => 'nama_pewaris', 'label' => 'Nama Pewaris (Almarhum/Almarhumah)', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nik_pewaris', 'label' => 'NIK Pewaris', 'type' => 'nik', 'required' => false, 'sensitive' => true],
                    ['key' => 'ttl_pewaris', 'label' => 'Tempat, Tanggal Lahir Pewaris', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'tanggal_meninggal', 'label' => 'Tanggal Meninggal Pewaris', 'type' => 'date', 'required' => true],
                    ['key' => 'alamat_terakhir_pewaris', 'label' => 'Alamat Terakhir Pewaris', 'type' => 'text', 'required' => true, 'max' => 300],
                    ['key' => 'nama_ahli_waris_pertama', 'label' => 'Nama Ahli Waris Pelapor / Pertama', 'type' => 'text', 'required' => true, 'max' => 120, 'autofill' => 'applicant_name'],
                    ['key' => 'nik_ahli_waris_pertama', 'label' => 'NIK Ahli Waris Pelapor', 'type' => 'nik', 'required' => true, 'autofill' => 'nik', 'sensitive' => true],
                    ['key' => 'hubungan_pewaris', 'label' => 'Hubungan dengan Pewaris', 'type' => 'select', 'required' => true, 'options' => ['Istri', 'Suami', 'Anak kandung', 'Orang tua', 'Saudara', 'Lainnya']],
                    [
                        'key' => 'daftar_ahli_waris',
                        'label' => 'Daftar Seluruh Ahli Waris',
                        'type' => 'repeater',
                        'required' => true,
                        'columns' => [
                            ['key' => 'nama', 'label' => 'Nama Lengkap', 'type' => 'text'],
                            ['key' => 'nik', 'label' => 'NIK', 'type' => 'text'],
                            ['key' => 'hubungan', 'label' => 'Hubungan Keluarga', 'type' => 'text'],
                            ['key' => 'alamat', 'label' => 'Alamat', 'type' => 'text'],
                        ],
                    ],
                    ['key' => 'tujuan_surat', 'label' => 'Tujuan Pembuatan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                    ['key' => 'keterangan_tambahan', 'label' => 'Keterangan Tambahan', 'type' => 'textarea', 'required' => false, 'max' => 800],
                ],
                'requirements' => [
                    ['code' => 'ktp_ahli_waris', 'label' => 'KTP Seluruh Ahli Waris (Gabung PDF atau Foto Terbaca)', 'is_required' => true],
                    ['code' => 'kk_pewaris', 'label' => 'KK Pewaris / Dokumen Keluarga yang Relevan', 'is_required' => true],
                    ['code' => 'surat_kematian', 'label' => 'Surat Keterangan / Akta Kematian Pewaris', 'is_required' => true],
                    ['code' => 'ktp_pewaris', 'label' => 'KTP Pewaris (Jika Tersedia)', 'is_required' => false],
                    ['code' => 'dokumen_perkawinan', 'label' => 'Buku Nikah / Akta Perkawinan Pewaris', 'is_required' => false],
                    ['code' => 'hubungan_keluarga', 'label' => 'Dokumen Pendukung Hubungan Keluarga & Tambahan', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKAW',
                    'name' => 'Template Surat Keterangan Ahli Waris',
                    'numbering_format' => '474.4/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN AHLI WARIS',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, berdasarkan hasil verifikasi berkas keluarga dan saksi wilayah, menerangkan bahwa almarhum/almarhumah:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Pewaris</td><td>: <strong>{{data.nama_pewaris}}</strong> (NIK: {{data.nik_pewaris}})</td></tr>'
                        .'<tr><td>TTL / Meninggal</td><td>: {{data.ttl_pewaris}} / {{data.tanggal_meninggal}}</td></tr>'
                        .'<tr><td>Alamat Terakhir</td><td>: {{data.alamat_terakhir_pewaris}}</td></tr>'
                        .'<tr><td>Tujuan Surat</td><td>: {{data.tujuan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Meninggalkan ahli waris yang telah diverifikasi identitas serta hubungan keluarganya sebagai berikut:</p>'
                        .'{{tabel.ahli_waris}}',
                    'closing_note' => 'Demikian Surat Keterangan Ahli Waris ini dicatat dan disahkan sesuai ketentuan serta kewenangan Desa.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKBN',
                'slug' => 'surat-keterangan-beda-nama',
                'name' => 'Surat Keterangan Beda Nama',
                'short_name' => 'Beda Nama',
                'category' => 'Kependudukan & Tempat Tinggal',
                'description' => 'Surat keterangan untuk menjelaskan perbedaan penulisan nama pada dua dokumen administrasi milik orang yang sama.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'Desa hanya menerangkan fakta perbedaan ejaan pada dokumen yang diverifikasi. Perbaikan data resmi kependudukan tetap melalui Disdukcapil atau instansi penerbit.',
                'fields' => [
                    ['key' => 'nama_dokumen_1', 'label' => 'Nama pada Dokumen Pertama', 'type' => 'text', 'required' => true, 'max' => 150, 'autofill' => 'applicant_name'],
                    ['key' => 'jenis_dokumen_1', 'label' => 'Jenis Dokumen Pertama', 'type' => 'select', 'required' => true, 'options' => ['KTP', 'Kartu Keluarga (KK)', 'Ijazah', 'Akta Kelahiran', 'Buku Nikah', 'Sertifikat / Lainnya']],
                    ['key' => 'nama_dokumen_2', 'label' => 'Nama pada Dokumen Kedua', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'jenis_dokumen_2', 'label' => 'Jenis Dokumen Kedua', 'type' => 'select', 'required' => true, 'options' => ['Ijazah', 'Akta Kelahiran', 'Buku Nikah', 'KTP', 'Kartu Keluarga (KK)', 'BPJS / Rekening / Lainnya']],
                    ['key' => 'alasan_perbedaan', 'label' => 'Penjelasan / Alasan Perbedaan Nama', 'type' => 'textarea', 'required' => true, 'max' => 600],
                    ['key' => 'keperluan_surat', 'label' => 'Keperluan Surat', 'type' => 'text', 'required' => true, 'max' => 300, 'autofill' => 'purpose'],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => true],
                    ['code' => 'dokumen_1', 'label' => 'Dokumen Pertama yang Mencantumkan Nama', 'is_required' => true],
                    ['code' => 'dokumen_2', 'label' => 'Dokumen Kedua yang Mencantumkan Nama', 'is_required' => true],
                    ['code' => 'pendukung_lain', 'label' => 'Dokumen Pendukung Lainnya (Opsional)', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKBN',
                    'name' => 'Template Surat Keterangan Beda Nama',
                    'numbering_format' => '470/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN BEDA NAMA',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, menerangkan bahwa pemohon:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Sesuai Identitas Utama</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{pemohon.nik}} / {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Alamat</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Tercatat pada {{data.jenis_dokumen_1}}</td><td>: <strong>{{data.nama_dokumen_1}}</strong></td></tr>'
                        .'<tr><td>Tercatat pada {{data.jenis_dokumen_2}}</td><td>: <strong>{{data.nama_dokumen_2}}</strong></td></tr>'
                        .'<tr><td>Keterangan Perbedaan</td><td>: {{data.alasan_perbedaan}}</td></tr>'
                        .'<tr><td>Keperluan</td><td>: {{data.keperluan_surat}}</td></tr>'
                        .'</tbody></table>'
                        .'<p>Berdasarkan dokumen fisik yang diperiksa, kedua penulisan nama tersebut di atas merujuk kepada satu orang yang sama.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Beda Nama ini diterbitkan sesuai fakta dokumen untuk dipergunakan sebagaimana mestinya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SKRT',
                'slug' => 'surat-keterangan-riwayat-tanah',
                'name' => 'Surat Keterangan Riwayat Tanah',
                'short_name' => 'Riwayat Tanah',
                'category' => 'Verifikasi Khusus & Pertanahan',
                'description' => 'Pencatatan riwayat penguasaan, peralihan, dan batas-batas bidang tanah berdasarkan buku/arsip desa serta pemeriksaan lapangan.',
                'is_priority' => false,
                'requires_special_verification' => true,
                'supports_digital_signature' => false,
                'legal_notice' => 'Riwayat tanah wajib dicocokkan dengan arsip desa dan kondisi lapangan. Surat keterangan desa bukan sertifikat hak atas tanah dan bukan penetapan hak milik.',
                'fields' => [
                    ['key' => 'lokasi_tanah', 'label' => 'Lokasi Bidang Tanah', 'type' => 'text', 'required' => true, 'max' => 300],
                    ['key' => 'luas_tanah_m2', 'label' => 'Luas Tanah (m²)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 10000000],
                    ['key' => 'nomor_persil_kohir', 'label' => 'Nomor Persil / Kohir / Letter C (Jika Ada)', 'type' => 'text', 'required' => false, 'max' => 80],
                    ['key' => 'nama_pemilik_sebelumnya', 'label' => 'Nama Pemilik Sebelumnya', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'nama_pemilik_sekarang', 'label' => 'Nama Pemilik / Penguasa Sekarang', 'type' => 'text', 'required' => true, 'max' => 120, 'autofill' => 'applicant_name'],
                    ['key' => 'asal_usul_tanah', 'label' => 'Asal-Usul Tanah', 'type' => 'select', 'required' => true, 'options' => ['Warisan', 'Jual beli', 'Hibah', 'Pembagian keluarga', 'Penguasaan lama', 'Lainnya']],
                    ['key' => 'tahun_perolehan', 'label' => 'Tahun Perolehan Tanah', 'type' => 'number', 'required' => true, 'min' => 1900, 'max' => 2100],
                    ['key' => 'cara_perolehan', 'label' => 'Cara Perolehan Tanah', 'type' => 'select', 'required' => true, 'options' => ['Akta jual beli / PPAT', 'Surat hibah / waris keluarga', 'Keterangan garapan lama', 'Peralihan adat/lainnya']],
                    ['key' => 'status_sengketa', 'label' => 'Status Sengketa', 'type' => 'select', 'required' => true, 'options' => ['Tidak dalam sengketa', 'Dalam klarifikasi batas']],
                    ['key' => 'batas_utara', 'label' => 'Batas Sebelah Utara', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'batas_selatan', 'label' => 'Batas Sebelah Selatan', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'batas_timur', 'label' => 'Batas Sebelah Timur', 'type' => 'text', 'required' => true, 'max' => 150],
                    ['key' => 'batas_barat', 'label' => 'Batas Sebelah Barat', 'type' => 'text', 'required' => true, 'max' => 150],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'bukti_tanah', 'label' => 'Dokumen Kepemilikan atau Penguasaan Tanah yang Tersedia', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => false],
                    ['code' => 'bukti_transaksi', 'label' => 'Bukti Transaksi / Akta / Dokumen Waris', 'is_required' => false],
                    ['code' => 'sppt_pbb', 'label' => 'SPPT PBB Terbaru (Jika Tersedia)', 'is_required' => false],
                    ['code' => 'pendukung_lain', 'label' => 'Dokumen Pendukung Riwayat Tanah Lainnya', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SKRT',
                    'name' => 'Template Surat Keterangan Riwayat Tanah',
                    'numbering_format' => '593/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT KETERANGAN RIWAYAT TANAH',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, berdasarkan buku register/arsip pertanahan desa dan hasil verifikasi batas lapangan, menerangkan riwayat sebidang tanah sebagai berikut:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Pemohon / NIK</td><td>: {{pemohon.nama}} / {{pemohon.nik}}</td></tr>'
                        .'<tr><td>Lokasi &amp; Luas Tanah</td><td>: {{data.lokasi_tanah}} (Luas ± {{data.luas_tanah_m2}} m²)</td></tr>'
                        .'<tr><td>Nomor Persil / Kohir</td><td>: {{data.nomor_persil_kohir}}</td></tr>'
                        .'<tr><td>Pemilik Sebelumnya</td><td>: {{data.nama_pemilik_sebelumnya}}</td></tr>'
                        .'<tr><td>Pemilik / Penguasa Sekarang</td><td>: <strong>{{data.nama_pemilik_sekarang}}</strong></td></tr>'
                        .'<tr><td>Asal-Usul &amp; Tahun Perolehan</td><td>: {{data.asal_usul_tanah}} — Tahun {{data.tahun_perolehan}} ({{data.cara_perolehan}})</td></tr>'
                        .'<tr><td>Status Sengketa</td><td>: {{data.status_sengketa}}</td></tr>'
                        .'</tbody></table>'
                        .'{{tabel.batas_tanah}}'
                        .'<p>Catatan: Surat keterangan riwayat tanah ini bukan merupakan sertifikat hak atas tanah.</p>',
                    'closing_note' => 'Demikian Surat Keterangan Riwayat Tanah ini diterbitkan sesuai catatan arsip desa untuk keperluan administrasi sebagaimana mestinya.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
            [
                'code' => 'SPSKCK',
                'slug' => 'surat-pengantar-skck',
                'name' => 'Surat Pengantar SKCK',
                'short_name' => 'Pengantar SKCK',
                'category' => 'Layanan Kepolisian & Umum',
                'description' => 'Surat pengantar resmi Pemerintah Desa untuk pengurusan Surat Keterangan Catatan Kepolisian (SKCK) di Polsek/Polres.',
                'is_priority' => false,
                'requires_special_verification' => false,
                'supports_digital_signature' => true,
                'legal_notice' => 'SKCK diterbitkan oleh Kepolisian (Polri). Pemerintah Desa hanya menerbitkan surat pengantar sesuai kewenangannya.',
                'fields' => [
                    ['key' => 'agama', 'label' => 'Agama Sesuai Identitas', 'type' => 'select', 'required' => true, 'options' => ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu']],
                    ['key' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text', 'required' => true, 'max' => 120],
                    ['key' => 'keperluan_skck', 'label' => 'Keperluan Pembuatan SKCK', 'type' => 'select', 'required' => true, 'options' => ['Melamar pekerjaan', 'Pendaftaran CPNS/PPPK', 'Pendidikan', 'Persyaratan administrasi', 'Keperluan lainnya']],
                    ['key' => 'instansi_tujuan', 'label' => 'Instansi / Perusahaan Tujuan', 'type' => 'text', 'required' => true, 'max' => 180],
                ],
                'requirements' => [
                    ['code' => 'ktp', 'label' => 'KTP Pemohon', 'is_required' => true],
                    ['code' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'is_required' => true],
                    ['code' => 'tambahan_sop', 'label' => 'Dokumen Tambahan SOP Pelayanan Desa (Jika Diperlukan)', 'is_required' => false],
                ],
                'template' => [
                    'code' => 'TPL-SPSKCK',
                    'name' => 'Template Surat Pengantar SKCK',
                    'numbering_format' => '331/{seq}/{roman_month}/{year}',
                    'subject_line' => 'SURAT PENGANTAR PEMBUATAN SKCK',
                    'body_html' => '<p>Yang bertanda tangan di bawah ini {{pejabat.jabatan}}, {{desa.official_name}}, Kecamatan {{desa.subdistrict_name}}, {{desa.regency_name}}, menerangkan bahwa:</p>'
                        .'<table class="letter-table"><tbody>'
                        .'<tr><td>Nama Lengkap</td><td>: <strong>{{pemohon.nama}}</strong></td></tr>'
                        .'<tr><td>NIK / Nomor KK</td><td>: {{pemohon.nik}} / {{pemohon.no_kk}}</td></tr>'
                        .'<tr><td>Tempat, Tanggal Lahir</td><td>: {{pemohon.ttl}}</td></tr>'
                        .'<tr><td>Jenis Kelamin / Agama</td><td>: {{pemohon.jenis_kelamin}} / {{data.agama}}</td></tr>'
                        .'<tr><td>Pekerjaan</td><td>: {{data.pekerjaan}}</td></tr>'
                        .'<tr><td>Alamat</td><td>: {{pemohon.alamat}}</td></tr>'
                        .'<tr><td>Keperluan SKCK</td><td>: {{data.keperluan_skck}} ({{data.instansi_tujuan}})</td></tr>'
                        .'</tbody></table>'
                        .'<p>Sepanjang pengetahuan dan catatan Pemerintah Desa, yang bersangkutan adalah warga berdomisili baik dan membutuhkan pengantar pengurusan SKCK di Kepolisian setempat.</p>',
                    'closing_note' => 'Demikian Surat Pengantar SKCK ini diberikan untuk dipergunakan sesuai ketentuan Kepolisian RI.',
                    'signatory_title' => 'Kepala Desa Satriamekar',
                ],
            ],
        ];
    }
}
