@extends('layouts.public')

@section('title', 'Potensi Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Potensi Desa']]" />
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Potensi Desa &amp; Produk Unggulan</h1>
                <p class="mt-1.5 max-w-[65ch] text-[15px] text-ink-muted">Mengenal kekayaan wisata budaya, sektor pertanian, peternakan, kerajinan, serta direktori UMKM warga Desa Satria Mekar.</p>
            </div>
            <x-ui.button :href="route('potensi.umkm.index')" variant="primary">
                <x-ui.icon name="store" class="w-4 h-4" />
                <span>Buka Direktori UMKM</span>
            </x-ui.button>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-12">
    {{-- Filter Kategori Potensi --}}
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('potensi.index') }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $categorySlug === '' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">
            Semua Potensi
        </a>
        @foreach($categories as $category)
            <a href="{{ route('potensi.index', ['kategori' => $category->slug]) }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $categorySlug === $category->slug ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">
                {{ $category->name }} ({{ $category->potentials_count }})
            </a>
        @endforeach
    </div>

    {{-- Daftar Potensi Desa --}}
    @if($potentials->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($potentials as $potential)
                <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                    <div class="aspect-[4/3] w-full overflow-hidden bg-brand-mist">
                        @if($potential->coverMedia?->publicUrl())
                            <img src="{{ $potential->coverMedia->publicUrl() }}" alt="{{ $potential->title }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-brand-forest">
                                <x-ui.icon name="compass" class="w-9 h-9 opacity-60" />
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded bg-brand-mist px-2 py-0.5 font-semibold text-brand-forest">{{ $potential->category?->name }}</span>
                            @if($potential->location || $potential->administrativeUnit)
                                <span class="text-ink-muted">{{ $potential->location ?: $potential->administrativeUnit?->unit_name }}</span>
                            @endif
                        </div>
                        <h2 class="mt-2.5 font-heading text-lg font-bold text-ink">{{ $potential->title }}</h2>
                        <div class="mt-2 text-sm leading-relaxed text-ink-muted line-clamp-3">
                            {{ strip_tags($potential->description) }}
                        </div>
                        @if($potential->source_note)
                            <p class="mt-auto pt-4 text-xs text-ink-muted">Sumber: {{ $potential->source_note }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$potentials" />
    @else
        <x-ui.empty-state
            icon="compass"
            title="Data Potensi Desa Belum Tersedia"
            description="Informasi potensi desa untuk kategori ini sedang disusun oleh Pemerintah Desa."
        />
    @endif

    {{-- Sorotan Produk Unggulan UMKM --}}
    @if($featuredProducts->isNotEmpty())
        <section class="border-t border-line pt-10">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-green">Produk Lokal</p>
                    <h2 class="mt-1 font-heading text-xl sm:text-2xl font-bold text-ink">Produk Unggulan UMKM Desa</h2>
                </div>
                <a href="{{ route('potensi.umkm.index') }}" class="text-sm font-semibold text-brand-green hover:underline">Lihat Direktori UMKM &rarr;</a>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($featuredProducts as $product)
                    <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                        <a href="{{ route('potensi.produk.show', $product->slug) }}"
                           aria-label="Lihat detail produk {{ $product->product_name }}"
                           class="block aspect-[4/3] w-full overflow-hidden bg-surface-alt">
                            @if($product->mediaAsset?->publicUrl())
                                <img src="{{ $product->mediaAsset->publicUrl() }}" alt="{{ $product->product_name }}" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-brand-mist text-brand-forest">
                                    <x-ui.icon name="store" class="w-8 h-8 opacity-60" />
                                </div>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-xs font-medium text-brand-green">{{ $product->business?->business_name }}</p>
                            <h3 class="mt-1 font-heading text-base font-bold text-ink">
                                <a href="{{ route('potensi.produk.show', $product->slug) }}" class="hover:text-brand-forest hover:underline">{{ $product->product_name }}</a>
                            </h3>
                            @if($product->price_label)
                                <p class="mt-1.5 text-sm font-semibold text-ink tabular-nums">{{ $product->price_label }}</p>
                            @endif
                            <div class="mt-auto pt-3 flex items-center justify-between gap-3">
                                <a href="{{ route('potensi.produk.show', $product->slug) }}" class="text-sm font-semibold text-brand-forest hover:underline">Detail Produk &rarr;</a>
                                <a href="{{ route('potensi.umkm.show', $product->business->slug) }}" class="text-xs font-medium text-brand-green hover:underline">Lihat Usaha</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
