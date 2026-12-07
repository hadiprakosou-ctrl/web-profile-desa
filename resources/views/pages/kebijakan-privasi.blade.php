@extends('layouts.public')

@section('title', 'Kebijakan Privasi | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Kebijakan Privasi']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Kebijakan Privasi Portal Resmi Desa</h1>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <article class="max-w-[68ch] rounded-lg border border-line bg-white p-6 sm:p-8 editorial-prose">
        <p>
            Portal Resmi {{ $profile?->official_name ?? 'Pemerintah Desa Satria Mekar' }} diselenggarakan untuk menyediakan informasi publik mengenai profil desa, berita kegiatan, pengumuman resmi, agenda, data statistik agregat, serta dokumen publik yang terbuka bagi masyarakat.
        </p>

        <h2>1. Prinsip Minimisasi Data Pribadi</h2>
        <p>
            Seluruh halaman publik pada portal ini dapat diakses tanpa pendaftaran akun warga dan tanpa permintaan nomor identitas pribadi. Portal Phase 1 tidak mengumpulkan, menyimpan, maupun menampilkan Nomor Induk Kependudukan (NIK), nomor Kartu Keluarga (KK), tanggal lahir individual, atau daftar penerima bantuan sosial perseorangan.
        </p>

        <h2>2. Data Statistik &amp; Dokumen Publik</h2>
        <p>
            Statistik kependudukan yang dipublikasikan bersifat agregat (ringkasan kelompok tanpa identitas individu). Setiap dokumen publik yang tersedia telah melalui verifikasi klasifikasi informasi publik sesuai ketentuan Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik dan Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
        </p>

        <h2>3. Permintaan Koreksi atau Penghapusan</h2>
        <p>
            Apabila terdapat pertanyaan terkait informasi publik atau permintaan koreksi pencantuman foto/kontak usaha yang dipublikasikan, masyarakat dapat menghubungi kantor desa melalui kanal resmi pada halaman <a href="{{ route('kontak') }}">Kontak Resmi</a>.
        </p>
    </article>
</div>
@endsection
