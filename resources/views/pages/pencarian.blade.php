@extends('layouts.public')

@section('title', 'Pencarian Informasi | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Pencarian']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Pencarian Informasi Publik</h1>

        <form action="{{ route('pencarian') }}" method="GET" role="search" class="mt-5 flex max-w-2xl gap-2">
            <label for="search-page-q" class="sr-only">Kata kunci pencarian</label>
            <input id="search-page-q" type="search" name="q" value="{{ $q }}" placeholder="Ketik kata kunci berita, pengumuman, UMKM, atau dokumen..."
                   class="min-h-[44px] flex-1 rounded border border-line-strong bg-white px-3.5 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
            <x-ui.button type="submit" variant="primary">Cari</x-ui.button>
        </form>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
    @if($q === '')
        <x-ui.empty-state
            icon="search"
            title="Masukkan Kata Kunci Pencarian"
            description="Cari berita desa, pengumuman resmi, agenda kegiatan, profil UMKM, potensi desa, dan dokumen publik terbit."
        />
    @elseif(mb_strlen($q) < 2)
        <x-ui.alert tone="warning">Masukkan minimal 2 karakter untuk mencari konten publik.</x-ui.alert>
    @elseif($totalResults === 0)
        <x-ui.empty-state
            icon="search"
            title="Tidak Ditemukan Hasil untuk “{{ $q }}”"
            description="Coba gunakan kata kunci yang lebih umum atau jelajahi kategori melalui menu navigasi di atas."
            :action-href="route('informasi.berita.index')"
            action-label="Jelajahi Berita Desa"
        />
    @else
        <p class="text-sm text-ink-muted tabular-nums">
            Ditemukan <strong>{{ $totalResults }}</strong> hasil publik untuk kata kunci <strong>“{{ $q }}”</strong>.
        </p>

        @if($results['news']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Berita Desa ({{ $results['news']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['news'] as $post)
                        <li class="py-2.5">
                            <a href="{{ route('informasi.berita.show', $post->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $post->title }}</a>
                            <p class="text-xs text-ink-muted">{{ $post->category?->name }} &bull; {{ $post->published_at?->translatedFormat('d M Y') }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['announcements']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Pengumuman Aktif ({{ $results['announcements']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['announcements'] as $item)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <a href="{{ route('informasi.pengumuman.show', $item->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $item->title }}</a>
                            <x-ui.badge :tone="$item->priority->badgeTone()">{{ $item->priority->label() }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['events']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Agenda Kegiatan ({{ $results['events']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['events'] as $event)
                        <li class="py-2.5">
                            <a href="{{ route('informasi.agenda.show', $event->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $event->title }}</a>
                            <p class="text-xs text-ink-muted">{{ $event->starts_at->translatedFormat('d M Y') }} {{ $event->location ? '• '.$event->location : '' }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['businesses']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Direktori UMKM ({{ $results['businesses']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['businesses'] as $umkm)
                        <li class="py-2.5">
                            <a href="{{ route('potensi.umkm.show', $umkm->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $umkm->business_name }}</a>
                            <p class="text-xs text-ink-muted">{{ $umkm->category?->name }} &bull; {{ $umkm->administrativeUnit?->unit_name }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['products']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Produk Lokal ({{ $results['products']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['products'] as $prod)
                        <li class="py-2.5">
                            <a href="{{ route('potensi.produk.show', $prod->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $prod->product_name }}</a>
                            <p class="text-xs text-ink-muted">{{ $prod->business?->business_name }} {{ $prod->price_label ? '• '.$prod->price_label : '' }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['potentials']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Potensi Desa ({{ $results['potentials']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['potentials'] as $pot)
                        <li class="py-2.5">
                            <a href="{{ route('potensi.index', ['kategori' => $pot->category?->slug]) }}" class="font-semibold text-brand-forest hover:underline">{{ $pot->title }}</a>
                            <p class="text-xs text-ink-muted">{{ $pot->category?->name }} {{ $pot->location ? '• '.$pot->location : '' }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($results['documents']->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Dokumen Publik ({{ $results['documents']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['documents'] as $doc)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-ink">{{ $doc->title }}</p>
                                <p class="text-xs text-ink-muted">{{ $doc->category?->name }} &bull; Tahun {{ $doc->document_year }}</p>
                            </div>
                            <x-ui.button :href="route('dokumen.unduh', $doc->slug)" variant="secondary" size="sm">Unduh</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if(($results['guides'] ?? collect())->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Panduan Layanan Surat ({{ $results['guides']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['guides'] as $guide)
                        <li class="py-2.5">
                            <a href="{{ route('layanan.show', $guide->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $guide->title }}</a>
                            <p class="text-xs text-ink-muted">{{ $guide->category->label() }} &bull; {{ $guide->estimated_duration }} &bull; {{ $guide->fee_note }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if(($results['ppid'] ?? collect())->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-5 space-y-3">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2">Informasi Publik PPID ({{ $results['ppid']->count() }})</h2>
                <ul class="divide-y divide-line text-sm">
                    @foreach($results['ppid'] as $ppidItem)
                        <li class="py-2.5">
                            <a href="{{ route('ppid.index', ['klasifikasi' => $ppidItem->classification->value]) }}" class="font-semibold text-brand-forest hover:underline">{{ $ppidItem->title }}</a>
                            <p class="text-xs text-ink-muted">{{ $ppidItem->classification->label() }} &bull; {{ $ppidItem->responsible_unit }} ({{ $ppidItem->published_year }})</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</div>
@endsection
