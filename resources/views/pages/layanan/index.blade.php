@extends('layouts.public')

@section('title', 'Panduan Layanan Administrasi Warga | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Panduan resmi persyaratan berkas, alur loket, estimasi waktu selesai, dan ketentuan biaya layanan administrasi Desa Satria Mekar.')

@section('content')
<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Panduan Layanan Surat']]" />
        <h1 class="font-heading text-2xl font-bold text-ink sm:text-[32px]">Panduan Persyaratan Layanan Surat</h1>
        <p class="mt-2 max-w-3xl text-sm text-ink-muted">
            Informasi terbuka mengenai berkas yang perlu disiapkan, alur pengurusan di balai desa, estimasi waktu penyelesaian, serta ketentuan biaya. Halaman ini hanya berisi panduan informasi publik dan tidak mengumpulkan atau menyimpan NIK warga.
        </p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
    <form action="{{ route('layanan.index') }}" method="GET" class="mb-8 rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="layanan-q" class="sr-only">Cari layanan surat</label>
                <input id="layanan-q" type="search" name="q" value="{{ $search }}" placeholder="Cari layanan, misal: Domisili, SKU, SKTM, KTP..."
                       class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-base text-ink focus:border-brand-green focus:outline-none md:text-sm">
            </div>
            <div class="md:col-span-4">
                <label for="layanan-kat" class="sr-only">Kategori layanan</label>
                <select id="layanan-kat" name="kategori" class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-base text-ink focus:border-brand-green focus:outline-none md:text-sm">
                    <option value="">Semua Kategori Layanan</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->value }}" @selected($categoryFilter === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <x-ui.button type="submit" variant="primary" class="w-full">Cari</x-ui.button>
                @if($search !== '' || $categoryFilter !== '')
                    <a href="{{ route('layanan.index') }}" class="inline-flex min-h-[44px] items-center justify-center rounded border border-line-strong px-3 text-sm font-medium text-ink-muted hover:bg-surface-alt">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if($guides->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($guides as $guide)
                <article class="flex h-full flex-col justify-between rounded-lg border border-line bg-white p-5 transition-colors hover:border-brand-green">
                    <div>
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge tone="mist">{{ $guide->category->label() }}</x-ui.badge>
                            <span class="text-xs font-semibold text-semantic-success-text">{{ $guide->fee_note }}</span>
                        </div>
                        <h2 class="font-heading text-lg font-bold text-ink">
                            <a href="{{ route('layanan.show', $guide->slug) }}" class="hover:text-brand-forest hover:underline">
                                {{ $guide->title }}
                            </a>
                        </h2>
                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-muted">{{ $guide->summary }}</p>
                    </div>

                    <div class="mt-5 border-t border-line pt-4">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="clock" class="h-3.5 w-3.5 text-brand-forest" />
                                {{ $guide->estimated_duration }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="file-text" class="h-3.5 w-3.5 text-brand-forest" />
                                {{ count($guide->requirements_json ?? []) }} Berkas Syarat
                            </span>
                        </div>

                        <a href="{{ route('layanan.show', $guide->slug) }}"
                           class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded bg-brand-mist px-4 text-sm font-semibold text-brand-forest transition-colors hover:bg-brand-forest hover:text-white">
                            <span>Lihat Persyaratan &amp; Alur</span>
                            <x-ui.icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <x-ui.empty-state
            title="Panduan Layanan Belum Tersedia"
            description="Belum ada panduan layanan surat yang cocok dengan pencarian Anda, atau layanan sedang dalam pemutakhiran."
            icon="file-text"
        >
            @if($search !== '' || $categoryFilter !== '')
                <a href="{{ route('layanan.index') }}" class="inline-flex min-h-[44px] items-center rounded bg-brand-forest px-4 text-sm font-semibold text-white">
                    Tampilkan Semua Layanan
                </a>
            @endif
        </x-ui.empty-state>
    @endif

    <div class="mt-10 rounded-lg border border-line bg-surface-alt p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-heading text-base font-bold text-ink">Butuh Penjelasan Tambahan atau Cek Jam Pelayanan?</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Silakan datang langsung ke Balai {{ $profile?->official_name ?? 'Desa Satria Mekar' }} pada jam kerja dengan membawa dokumen asli dan fotokopi sesuai daftar syarat.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('kontak') }}" class="inline-flex min-h-[44px] items-center rounded bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-green">
                    Jam &amp; Kontak Balai Desa
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
