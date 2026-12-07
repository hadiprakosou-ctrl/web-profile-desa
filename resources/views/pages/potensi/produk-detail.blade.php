@extends('layouts.public')

@section('title', $product->product_name.' | Produk Lokal '.$business->business_name)
@section('meta_description', $product->description ?: 'Informasi produk lokal '.$product->product_name.' dari '.$business->business_name.', Desa Satria Mekar.')

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-10">
    <x-ui.breadcrumb :items="[
        ['label' => 'Potensi Desa', 'url' => route('potensi.index')],
        ['label' => 'Direktori UMKM', 'url' => route('potensi.umkm.index')],
        ['label' => $business->business_name, 'url' => route('potensi.umkm.show', $business->slug)],
        ['label' => $product->product_name],
    ]" />

    <section class="rounded-lg border border-line bg-white overflow-hidden lg:grid lg:grid-cols-12">
        <div class="lg:col-span-5 aspect-[4/3] lg:aspect-auto bg-brand-mist">
            @if($product->mediaAsset?->publicUrl())
                <img src="{{ $product->mediaAsset->publicUrl() }}"
                     alt="{{ $product->mediaAsset->alt_text ?: $product->product_name }}"
                     width="720"
                     height="540"
                     class="h-full w-full object-cover">
            @else
                <div class="flex h-full min-h-[240px] w-full items-center justify-center text-brand-forest">
                    <x-ui.icon name="store" class="w-12 h-12 opacity-60" />
                </div>
            @endif
        </div>

        <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if($product->is_featured)
                    <x-ui.badge tone="paddy">Produk Unggulan</x-ui.badge>
                @endif
                @if($business->category)
                    <span class="rounded bg-brand-mist px-2.5 py-1 font-semibold text-brand-forest">{{ $business->category->name }}</span>
                @endif
                @if($business->administrativeUnit)
                    <span class="rounded bg-surface-alt border border-line px-2.5 py-1 text-ink-muted">{{ $business->administrativeUnit->unit_name }}</span>
                @endif
            </div>

            <h1 class="mt-3 font-heading text-2xl sm:text-[30px] font-bold text-ink">{{ $product->product_name }}</h1>
            <p class="mt-1.5 text-sm text-ink-muted">
                Diproduksi oleh:
                <a href="{{ route('potensi.umkm.show', $business->slug) }}" class="font-semibold text-brand-forest hover:underline">
                    {{ $business->business_name }}
                </a>
                ({{ $business->owner_display_name }})
            </p>

            @if($product->description)
                <p class="mt-4 text-[15px] leading-relaxed text-ink">{{ $product->description }}</p>
            @else
                <p class="mt-4 text-sm text-ink-muted">Deskripsi rinci produk belum tersedia.</p>
            @endif

            <dl class="mt-6 grid grid-cols-1 gap-3 rounded-lg border border-line bg-surface-alt p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Kemasan / Varian</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $product->packaging_info ?: 'Belum tersedia' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Sertifikasi</dt>
                    <dd class="mt-1 font-medium text-brand-forest">{{ $product->certification_note ?: 'Belum tersedia' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Kisaran Harga</dt>
                    <dd class="mt-1 font-semibold text-ink tabular-nums">
                        {{ $product->price_label ?: 'Belum tersedia' }}
                        @if($product->price_label && $product->price_updated_at)
                            <span class="block text-xs font-normal text-ink-muted">Diperbarui {{ $product->price_updated_at->translatedFormat('d M Y') }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Wilayah Usaha</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $business->administrativeUnit?->unit_name ?? 'Desa Satria Mekar' }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                @if($business->whatsappHref())
                    <x-ui.button :href="$business->whatsappHref()" variant="primary" target="_blank" rel="noopener">
                        <x-ui.icon name="message-square" class="w-4 h-4" />
                        <span>Pesan / Hubungi via WhatsApp</span>
                    </x-ui.button>
                @else
                    <p class="text-xs text-ink-muted">Kontak pemesanan langsung tidak dipublikasikan atas dasar privasi pemilik usaha.</p>
                @endif

                <x-ui.button :href="route('potensi.umkm.show', $business->slug)" variant="secondary">
                    <x-ui.icon name="store" class="w-4 h-4" />
                    <span>Lihat Profil UMKM</span>
                </x-ui.button>
            </div>
        </div>
    </section>

    @if($relatedProducts->isNotEmpty())
        <section>
            <h2 class="font-heading text-xl font-bold text-ink">Produk Lainnya dari {{ $business->business_name }}</h2>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($relatedProducts as $rel)
                    <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                        <a href="{{ route('potensi.produk.show', $rel->slug) }}" class="block aspect-[4/3] w-full overflow-hidden bg-surface-alt">
                            @if($rel->mediaAsset?->publicUrl())
                                <img src="{{ $rel->mediaAsset->publicUrl() }}" alt="{{ $rel->product_name }}" width="640" height="480" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-brand-mist text-brand-forest">
                                    <x-ui.icon name="store" class="w-8 h-8 opacity-60" />
                                </div>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-4">
                            <h3 class="font-heading text-base font-bold text-ink">
                                <a href="{{ route('potensi.produk.show', $rel->slug) }}" class="hover:text-brand-forest hover:underline">{{ $rel->product_name }}</a>
                            </h3>
                            @if($rel->price_label)
                                <p class="mt-1 text-sm font-semibold text-ink tabular-nums">{{ $rel->price_label }}</p>
                            @endif
                            <a href="{{ route('potensi.produk.show', $rel->slug) }}" class="mt-auto pt-3 text-sm font-semibold text-brand-green hover:underline">Lihat Detail Produk &rarr;</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
