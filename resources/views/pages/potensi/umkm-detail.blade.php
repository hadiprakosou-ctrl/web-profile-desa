@extends('layouts.public')

@section('title', $business->business_name.' | Direktori UMKM Desa')

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-10">
    <x-ui.breadcrumb :items="[
        ['label' => 'Potensi Desa', 'url' => route('potensi.index')],
        ['label' => 'Direktori UMKM', 'url' => route('potensi.umkm.index')],
        ['label' => $business->business_name],
    ]" />

    <section class="rounded-lg border border-line bg-white overflow-hidden lg:grid lg:grid-cols-12">
        <div class="lg:col-span-5 aspect-[4/3] lg:aspect-auto bg-brand-mist">
            @if($business->coverMedia?->publicUrl())
                <img src="{{ $business->coverMedia->publicUrl() }}" alt="{{ $business->business_name }}" class="h-full w-full object-cover">
            @else
                <div class="flex h-full min-h-[240px] w-full items-center justify-center text-brand-forest">
                    <x-ui.icon name="store" class="w-12 h-12 opacity-60" />
                </div>
            @endif
        </div>

        <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if($business->category)
                    <span class="rounded bg-brand-mist px-2.5 py-1 font-semibold text-brand-forest">{{ $business->category->name }}</span>
                @endif
                @if($business->administrativeUnit)
                    <span class="rounded bg-surface-alt border border-line px-2.5 py-1 text-ink-muted">{{ $business->administrativeUnit->unit_name }}</span>
                @endif
            </div>

            <h1 class="mt-3 font-heading text-2xl sm:text-[30px] font-bold text-ink">{{ $business->business_name }}</h1>
            <p class="mt-1.5 text-sm font-medium text-ink-muted">Pemilik / Penanggung Jawab: {{ $business->owner_display_name }}</p>

            @if($business->description)
                <p class="mt-4 text-[15px] leading-relaxed text-ink">{{ $business->description }}</p>
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                @if($business->whatsappHref())
                    <x-ui.button :href="$business->whatsappHref()" variant="primary" target="_blank" rel="noopener">
                        <x-ui.icon name="message-square" class="w-4 h-4" />
                        <span>Hubungi via WhatsApp ({{ $business->visiblePublicPhone() }})</span>
                    </x-ui.button>
                @else
                    <p class="text-xs text-ink-muted">Kontak usaha tidak ditampilkan di portal publik.</p>
                @endif
            </div>
        </div>
    </section>

    <section>
        <h2 class="font-heading text-xl font-bold text-ink">Katalog Produk Lokal</h2>
        @if($business->products->isNotEmpty())
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($business->products as $product)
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
                        <div class="flex flex-1 flex-col p-5 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-heading text-base font-bold text-ink">
                                    <a href="{{ route('potensi.produk.show', $product->slug) }}" class="hover:text-brand-forest hover:underline">{{ $product->product_name }}</a>
                                </h3>
                                @if($product->is_featured)
                                    <x-ui.badge tone="paddy">Unggulan</x-ui.badge>
                                @endif
                            </div>
                            @if($product->description)
                                <p class="text-sm text-ink-muted">{{ $product->description }}</p>
                            @endif
                            <dl class="mt-auto pt-3 border-t border-line space-y-1 text-xs text-ink-muted">
                                @if($product->packaging_info)
                                    <div class="flex justify-between">
                                        <dt>Kemasan</dt>
                                        <dd class="font-medium text-ink">{{ $product->packaging_info }}</dd>
                                    </div>
                                @endif
                                @if($product->certification_note)
                                    <div class="flex justify-between">
                                        <dt>Sertifikasi</dt>
                                        <dd class="font-medium text-brand-forest">{{ $product->certification_note }}</dd>
                                    </div>
                                @endif
                                @if($product->price_label)
                                    <div class="flex justify-between">
                                        <dt>Kisaran Harga</dt>
                                        <dd class="font-semibold text-ink tabular-nums">
                                            {{ $product->price_label }}
                                            @if($product->price_updated_at)
                                                ({{ $product->price_updated_at->format('d/m/Y') }})
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-4">
                <x-ui.empty-state icon="store" title="Belum Ada Produk Tercatat" description="Daftar produk dari usaha ini sedang dilengkapi oleh admin." />
            </div>
        @endif
    </section>
</div>
@endsection
