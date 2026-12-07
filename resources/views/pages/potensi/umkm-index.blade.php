@extends('layouts.public')

@section('title', 'Direktori UMKM Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Potensi Desa', 'url' => route('potensi.index')],
            ['label' => 'Direktori UMKM'],
        ]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Direktori UMKM &amp; Usaha Warga</h1>
        <p class="mt-1.5 max-w-[68ch] text-[15px] text-ink-muted">Direktori informasi pelaku usaha mikro, kecil, dan menengah di Desa Satria Mekar. Kontak usaha hanya ditampilkan bagi pemilik usaha yang telah memberikan persetujuan resmi.</p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <form action="{{ route('potensi.umkm.index') }}" method="GET" class="mb-8 rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-5">
                <label for="umkm-search" class="sr-only">Cari UMKM</label>
                <input id="umkm-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama usaha atau produk..."
                       class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <label for="umkm-kat" class="sr-only">Kategori Usaha</label>
                <select id="umkm-kat" name="kategori" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Kategori Usaha</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label for="umkm-dusun" class="sr-only">Filter Dusun</label>
                <select id="umkm-dusun" name="dusun" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Wilayah</option>
                    @foreach($dusuns as $dusun)
                        <option value="{{ $dusun->unit_code }}" @selected($dusunCode === $dusun->unit_code)>{{ $dusun->unit_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1">
                <x-ui.button type="submit" variant="primary" class="w-full">Cari</x-ui.button>
            </div>
        </div>
    </form>

    @if($businesses->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($businesses as $business)
                <x-cards.umkm-card :business="$business" />
            @endforeach
        </div>

        <x-ui.pagination :paginator="$businesses" />
    @else
        <x-ui.empty-state
            icon="store"
            title="Belum Ada Data UMKM Ditemukan"
            description="{{ $search !== '' || $categorySlug !== '' || $dusunCode !== '' ? 'Tidak ada UMKM sesuai filter yang dipilih.' : 'Data direktori UMKM terverifikasi belum dipublikasikan.' }}"
            :action-href="($search !== '' || $categorySlug !== '' || $dusunCode !== '') ? route('potensi.umkm.index') : null"
            :action-label="($search !== '' || $categorySlug !== '' || $dusunCode !== '') ? 'Reset Pencarian' : null"
        />
    @endif
</div>
@endsection
