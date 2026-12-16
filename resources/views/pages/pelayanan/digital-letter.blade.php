<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $application->official_letter_number ?? $application->registration_number }} - {{ $application->letterType?->name }}</title>
    <style>
        @page { size: A4; margin: 18mm 20mm; }
        body { font-family: "Times New Roman", Times, serif; color: #111827; font-size: 12pt; line-height: 1.55; margin: 0 auto; max-width: 780px; padding: 24px; background: #fff; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 18px; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h2, .kop-text h3, .kop-text p { margin: 0; }
        .kop-text h3 { font-size: 13pt; text-transform: uppercase; letter-spacing: .5px; }
        .kop-text h2 { font-size: 16pt; text-transform: uppercase; letter-spacing: .8px; }
        .kop-text p { font-size: 10pt; margin-top: 2px; }
        .judul { text-align: center; margin: 16px 0 18px; }
        .judul h1 { margin: 0; font-size: 13.5pt; text-decoration: underline; text-transform: uppercase; }
        .judul p { margin: 4px 0 0; font-size: 11pt; }
        .letter-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .letter-table td { padding: 3px 6px; vertical-align: top; }
        .letter-table td:first-child { width: 36%; }
        .letter-grid { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 10.5pt; }
        .letter-grid th, .letter-grid td { border: 1px solid #374151; padding: 5px 8px; text-align: left; }
        .letter-closing { margin-top: 14px; }
        .ttd-wrap { margin-top: 28px; display: flex; justify-content: space-between; align-items: flex-end; }
        .verif-box { font-family: sans-serif; font-size: 9pt; color: #374151; border: 1px solid #d1d5db; padding: 8px 10px; max-width: 280px; }
        .ttd { text-align: center; min-width: 220px; }
        .ttd-space { height: 64px; }
        .no-print { font-family: sans-serif; margin-bottom: 18px; padding: 10px 14px; background: #f3f4f6; border: 1px solid #d1d5db; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .no-print-warning { font-family: sans-serif; margin-bottom: 14px; padding: 10px 14px; background: #fffbeb; border: 1px solid #f59e0b; color: #92400e; font-size: 10pt; line-height: 1.45; }
        .no-print-warning ul { margin: 6px 0 0 18px; padding: 0; }
        .no-print-warning a { color: #78350f; font-weight: 600; }
        @media print { .no-print, .no-print-warning { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    @php
        $isOfficialIssued = $application->status->isFinishedForDelivery();
    @endphp
    <div class="no-print">
        <span>
            @if($isOfficialIssued)
                <strong>Dokumen Resmi Siap Cetak</strong> &mdash; {{ $application->registration_number }}
            @else
                <strong>PRATINJAU DRAF (BELUM DISETUJUI &bull; {{ $application->status->label() }})</strong> &mdash; {{ $application->registration_number }}
            @endif
        </span>
        <button id="print-letter-btn" type="button">Cetak / Simpan PDF</button>
    </div>

    @if(! $isOfficialIssued)
        <div class="no-print-warning">
            <strong>Surat ini masih berupa pratinjau draf</strong> karena status pengajuan masih <em>{{ $application->status->label() }}</em>. Setujui pengajuan terlebih dahulu untuk menerbitkan nomor dan tanggal surat resmi.
        </div>
    @endif

    @if(! empty($placeholderWarnings))
        <div class="no-print-warning">
            <strong>Periksa Data Sebelum Dipakai Sungguhan:</strong>
            <ul>
                @foreach($placeholderWarnings as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
            <div style="margin-top:6px;">
                <a href="{{ route('admin.perangkat.index') }}">Perbarui Perangkat Desa</a> &middot;
                <a href="{{ route('admin.profil.edit') }}">Perbarui Identitas Desa</a>
            </div>
        </div>
    @endif

    <div class="kop">
        @if($profile?->logoMedia?->publicUrl())
            <img src="{{ $profile->logoMedia->publicUrl() }}" alt="Logo Desa" style="height:76px;width:auto;">
        @endif
        <div class="kop-text">
            <h3>Pemerintah {{ $profile?->regency_name ?? 'Kabupaten Bekasi' }}</h3>
            <h3>Kecamatan {{ $profile?->subdistrict_name ?? 'Tambun Utara' }}</h3>
            <h2>{{ $profile?->official_name ?? 'Pemerintah Desa Satriamekar' }}</h2>
            <p>{{ $profile?->address ?? 'Jl. Raya Pisangan, Desa Satriamekar' }} {{ $profile?->postal_code }}</p>
        </div>
    </div>

    <div class="judul">
        <h1>{{ $application->letterType?->activeTemplate?->subject_line ?? strtoupper($application->letterType?->name ?? 'SURAT KETERANGAN') }}</h1>
        <p>Nomor: {{ $application->official_letter_number ?? '-' }}</p>
    </div>

    <div class="isi">
        {!! $application->rendered_letter_html !!}
    </div>

    <div class="ttd-wrap">
        <div class="verif-box">
            <strong>Verifikasi Keaslian Surat</strong><br>
            Kode: {{ $application->verification_code }}<br>
            Cek: {{ route('pelayanan.surat.verify', $application->verification_code) }}
        </div>
        <div class="ttd">
            <p>{{ $profile?->village_name ?? 'Desa Satriamekar' }}, {{ ($application->approved_at ?? now())->translatedFormat('d F Y') }}</p>
            <p>{{ $application->letterType?->activeTemplate?->signatory_title ?? 'Kepala Desa Satriamekar' }}</p>
            <div class="ttd-space"></div>
            <p><strong>{{ $signatoryName ?? 'Pejabat Berwenang Desa' }}</strong></p>
        </div>
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('print-letter-btn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
