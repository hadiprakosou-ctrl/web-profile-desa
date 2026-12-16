<?php

namespace App\Services\Letter;

use App\Enums\ContentStatus;
use App\Models\LetterApplication;
use App\Models\LetterTemplate;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Services\HtmlSanitizerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class LetterTemplateRendererService
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
    ) {}

    public function resolveHeadOfficialName(): string
    {
        $headOfficial = VillageOfficial::query()
            ->where('status', ContentStatus::Published->value)
            ->where('is_active', true)
            ->whereHas('position', function ($q): void {
                $q->where('position_code', 'KADES')
                    ->orWhere('position_name', 'like', '%Kepala Desa%');
            })
            ->orderBy('display_order')
            ->first();

        return $headOfficial?->name ?? 'Pejabat Berwenang Desa';
    }

    /**
     * Deteksi apakah penandatangan atau profil kantor desa masih berisi data contoh/simulasi.
     *
     * @return array<int, string>
     */
    public function detectPlaceholderWarnings(?VillageProfile $profile = null): array
    {
        $warnings = [];
        $headName = $this->resolveHeadOfficialName();

        if ($headName === 'Pejabat Berwenang Desa' || str_contains(mb_strtolower($headName), 'contoh')) {
            $warnings[] = 'Nama Kepala Desa penandatangan masih berisi data contoh ("'.$headName.'"). Perbarui terlebih dahulu di menu Perangkat Desa sebelum mencetak surat resmi.';
        }

        $profile ??= VillageProfile::current();
        if ($profile) {
            $email = mb_strtolower((string) $profile->email);
            $phone = (string) $profile->phone;
            $officialName = mb_strtolower((string) $profile->official_name);

            if (str_contains($email, 'example.test') || str_contains($phone, '555-0100') || str_contains($officialName, 'contoh')) {
                $warnings[] = 'Identitas atau kontak kantor desa pada kop surat masih menggunakan data simulasi. Perbarui di menu Identitas & Profil sebelum digunakan secara resmi.';
            }
        }

        return $warnings;
    }

    public function generateOfficialLetterNumber(LetterTemplate $template): string
    {
        $now = now();
        $year = (int) $now->format('Y');
        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $roman = $romanMonths[(int) $now->format('n')] ?? 'I';

        $seq = LetterApplication::withTrashed()
            ->whereYear('approved_at', $year)
            ->whereNotNull('official_letter_number')
            ->count() + 1;

        $format = trim((string) $template->numbering_format) !== ''
            ? $template->numbering_format
            : '470/{seq}/{roman_month}/{year}';

        do {
            $candidate = strtr($format, [
                '{seq}' => str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                '{roman_month}' => $roman,
                '{year}' => (string) $year,
            ]);
            $exists = LetterApplication::withTrashed()->where('official_letter_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function render(LetterApplication $application, LetterTemplate $template, ?string $officialNumber = null): string
    {
        $application->loadMissing(['letterType', 'dataItems']);

        $profile = VillageProfile::current();
        $headOfficialName = $this->resolveHeadOfficialName();

        $issuedAt = $application->approved_at ?? now();
        $birthDateLabel = $application->birth_date ? $application->birth_date->translatedFormat('d F Y') : '-';
        $genderLabel = $application->gender === 'P' ? 'Perempuan' : 'Laki-laki';
        $letterNumber = $officialNumber ?? $application->official_letter_number ?? 'DRAFT-BELUM-TERBIT';

        $replacements = [
            '{{desa.village_name}}' => e($profile?->village_name ?? 'Desa Satriamekar'),
            '{{desa.official_name}}' => e($profile?->official_name ?? 'Pemerintah Desa Satriamekar'),
            '{{desa.subdistrict_name}}' => e($profile?->subdistrict_name ?? 'Tambun Utara'),
            '{{desa.regency_name}}' => e($profile?->regency_name ?? 'Kabupaten Bekasi'),
            '{{desa.province_name}}' => e($profile?->province_name ?? 'Jawa Barat'),
            '{{desa.address}}' => e($profile?->address ?? 'Desa Satriamekar, Tambun Utara, Kabupaten Bekasi'),
            '{{pejabat.nama}}' => e($headOfficialName),
            '{{pejabat.jabatan}}' => e($template->signatory_title ?: 'Kepala Desa Satriamekar'),
            '{{pemohon.nama}}' => e($application->applicant_name),
            '{{pemohon.nik}}' => e($application->decryptedNik()),
            '{{pemohon.no_kk}}' => e($application->decryptedKk()),
            '{{pemohon.ttl}}' => e(trim($application->birth_place.', '.$birthDateLabel, ', ')),
            '{{pemohon.jenis_kelamin}}' => e($genderLabel),
            '{{pemohon.alamat}}' => e($application->address),
            '{{pemohon.whatsapp}}' => e($application->whatsapp_number),
            '{{surat.nomor}}' => e($letterNumber),
            '{{surat.tanggal_terbit}}' => e($issuedAt->translatedFormat('d F Y')),
            '{{surat.keperluan}}' => e($application->purpose),
            '{{surat.kode_verifikasi}}' => e($application->verification_code),
        ];

        $rawMap = [];
        foreach ($application->dataItems as $item) {
            $value = $item->value_json ?? $item->value_text ?? '';
            if ($item->is_sensitive && is_string($value) && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (Throwable) {
                    // Fallback aman bila nilai belum terenkripsi
                }
            }
            $rawMap[$item->field_key] = $value;

            if (is_string($value) || is_numeric($value)) {
                $formatted = $this->formatFieldValue($item->field_key, $item->field_type, (string) $value);
                $replacements['{{data.'.$item->field_key.'}}'] = e($formatted !== '' ? $formatted : '-');
            }
        }

        // Pastikan placeholder opsional yang kosong tetap terisi tanda '-' bukan literal {{data.*}}
        $schema = $application->letterType?->fieldDefinitions() ?? [];
        foreach ($schema as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key !== '' && ! isset($replacements['{{data.'.$key.'}}'])) {
                $replacements['{{data.'.$key.'}}'] = '-';
            }
        }

        $replacements['{{tabel.ahli_waris}}'] = $this->renderHeirsTable($rawMap['daftar_ahli_waris'] ?? []);
        $replacements['{{tabel.batas_tanah}}'] = $this->renderLandBoundariesTable($rawMap);

        $safeTemplateBody = $this->sanitizer->clean((string) $template->body_html);
        $safeClosing = $template->closing_note ? '<p class="letter-closing">'.nl2br(e($template->closing_note)).'</p>' : '';

        return strtr($safeTemplateBody, $replacements).$safeClosing;
    }

    private function formatFieldValue(string $key, string $type, string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '-';
        }

        if ($type === 'date') {
            try {
                return Carbon::parse($trimmed)->translatedFormat('d F Y');
            } catch (Throwable) {
                return $trimmed;
            }
        }

        if ($type === 'datetime-local') {
            try {
                return Carbon::parse($trimmed)->translatedFormat('d F Y, H:i').' WIB';
            } catch (Throwable) {
                return $trimmed;
            }
        }

        if ($type === 'number' && (str_contains($key, 'penghasilan') || str_contains($key, 'omzet')) && is_numeric($trimmed)) {
            return number_format((float) $trimmed, 0, ',', '.');
        }

        return $trimmed;
    }

    private function renderHeirsTable(mixed $rows): string
    {
        if (! is_array($rows) || $rows === []) {
            return '<p><em>Belum ada daftar ahli waris tercatat.</em></p>';
        }

        $html = '<table class="letter-grid"><thead><tr>'
            .'<th>No</th><th>Nama Lengkap</th><th>NIK</th><th>Hubungan</th><th>Alamat</th>'
            .'</tr></thead><tbody>';

        $no = 1;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $html .= '<tr>'
                .'<td>'.($no++).'</td>'
                .'<td>'.e((string) ($row['nama'] ?? '-')).'</td>'
                .'<td>'.e((string) ($row['nik'] ?? '-')).'</td>'
                .'<td>'.e((string) ($row['hubungan'] ?? '-')).'</td>'
                .'<td>'.e((string) ($row['alamat'] ?? '-')).'</td>'
                .'</tr>';
        }

        return $html.'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>  $rawMap
     */
    private function renderLandBoundariesTable(array $rawMap): string
    {
        $directions = [
            'Sebelah Utara' => (string) ($rawMap['batas_utara'] ?? '-'),
            'Sebelah Selatan' => (string) ($rawMap['batas_selatan'] ?? '-'),
            'Sebelah Timur' => (string) ($rawMap['batas_timur'] ?? '-'),
            'Sebelah Barat' => (string) ($rawMap['batas_barat'] ?? '-'),
        ];

        $html = '<p><strong>Batas-Batas Bidang Tanah:</strong></p><table class="letter-table"><tbody>';
        foreach ($directions as $label => $value) {
            $html .= '<tr><td>'.e($label).'</td><td>: '.e($value !== '' ? $value : '-').'</td></tr>';
        }

        return $html.'</tbody></table>';
    }
}
