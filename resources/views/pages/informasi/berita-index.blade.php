@extends('layouts.public')

@section('title', 'Berita Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Indeks berita dan dokumentasi kegiatan resmi Pemerintah Desa Satria Mekar, Kecamatan Tambun Utara.')

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Informasi Desa'], ['label' => 'Berita Desa']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Informasi &amp; Berita Desa</h1>

        {{-- Tab Navigasi Antar-Submenu Informasi Desa --}}
        <div class="mt-5 flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('informasi.berita.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-brand-green bg-brand-mist px-4 text-sm font-semibold text-brand-forest whitespace-nowrap">
                Berita Desa
            </a>
            <a href="{{ route('informasi.pengumuman.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Pengumuman
            </a>
            <a href="{{ route('informasi.agenda.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Agenda Kegiatan
            </a>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    {{-- Filter Bar --}}
    <form action="{{ route('informasi.berita.index') }}" method="GET" class="mb-8 rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="filter-q" class="sr-only">Cari berita</label>
                <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Cari judul atau ringkasan berita..."
                       class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <label for="filter-kategori" class="sr-only">Filter kategori</label>
                <select id="filter-kategori" name="kategori" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>
                            {{ $category->name }} ({{ $category->posts_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="filter-tahun" class="sr-only">Filter tahun publikasi</label>
                <select id="filter-tahun" name="tahun" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected((string) $year === (string) $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="filter-urutan" class="sr-only">Urutkan</label>
                <select id="filter-urutan" name="urutan" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="terbaru" @selected($sort === 'desc')>Terbaru</option>
                    <option value="terlama" @selected($sort === 'asc')>Terlama</option>
                </select>
            </div>
            <div class="md:col-span-1">
                <x-ui.button type="submit" variant="primary" class="w-full">Filter</x-ui.button>
            </div>
        </div>
    </form>

    {{-- 8+4 Layout --}}
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8 space-y-6">
            @if($featuredPost)
                <article class="overflow-hidden rounded-lg border border-line bg-white sm:grid sm:grid-cols-12">
                    <a href="{{ route('informasi.berita.show', $featuredPost->slug) }}" class="sm:col-span-5 block aspect-[16/10] sm:aspect-auto sm:h-full overflow-hidden bg-brand-mist">
                        @if($featuredPost->thumbnailMedia?->publicUrl())
                            <img src="{{ $featuredPost->thumbnailMedia->publicUrl() }}" alt="{{ $featuredPost->title }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full min-h-[180px] w-full items-center justify-center text-brand-forest">
                                <x-ui.icon name="newspaper" class="w-8 h-8 opacity-60" />
                            </div>
                        @endif
                    </a>
                    <div class="sm:col-span-7 p-5 sm:p-6 flex flex-col">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-ui.badge tone="paddy">Sorotan</x-ui.badge>
                            @if($featuredPost->category)
                                <span class="font-semibold text-brand-forest">{{ $featuredPost->category->name }}</span>
                            @endif
                            <time datetime="{{ $featuredPost->published_at?->toIso8601String() }}" class="text-ink-muted tabular-nums">
                                {{ $featuredPost->published_at?->translatedFormat('d M Y') }}
                            </time>
                        </div>
                        <h2 class="mt-2.5 font-heading text-xl font-bold leading-snug text-ink">
                            <a href="{{ route('informasi.berita.show', $featuredPost->slug) }}" class="hover:text-brand-forest hover:underline">
                                {{ $featuredPost->title }}
                            </a>
                        </h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted line-clamp-3">
                            {{ $featuredPost->displayExcerpt(180) }}
                        </p>
                        <div class="mt-auto pt-4">
                            <a href="{{ route('informasi.berita.show', $featuredPost->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                                <span>Baca Selengkapnya</span>
                                <x-ui.icon name="arrow-right" class="w-4 h-4" />
                            </a>
                        </div>
                    </div>
                </article>
            @endif

            @if($posts->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    @foreach($posts as $post)
                        <x-cards.news-card :post="$post" />
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$posts" />
            @else
                <x-ui.empty-state
                    icon="newspaper"
                    title="Belum Ada Berita Ditemukan"
                    description="{{ $search !== '' || $categorySlug !== '' ? 'Tidak ada berita yang sesuai dengan filter pencarian Anda. Coba kata kunci yang lebih umum.' : 'Belum ada berita desa yang diterbitkan oleh Pemerintah Desa.' }}"
                    :action-href="($search !== '' || $categorySlug !== '') ? route('informasi.berita.index') : null"
                    :action-label="($search !== '' || $categorySlug !== '') ? 'Reset Filter' : null"
                />
            @endif
        </div>

        {{-- Sidebar (4 kol) --}}
        <aside class="lg:col-span-4 space-y-6">
            {{-- Widget Pengumuman Terbaru --}}
            <section class="rounded-lg border border-line bg-white p-5">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-heading text-base font-bold text-ink">Pengumuman Aktif</h2>
                    <a href="{{ route('informasi.pengumuman.index') }}" class="text-xs font-semibold text-brand-green hover:underline">Semua</a>
                </div>
                @if($latestAnnouncements->isNotEmpty())
                    <ul class="mt-3 divide-y divide-line">
                        @foreach($latestAnnouncements as $announcement)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <x-ui.badge :tone="$announcement->priority->badgeTone()" class="mb-1">{{ $announcement->priority->label() }}</x-ui.badge>
                                <a href="{{ route('informasi.pengumuman.show', $announcement->slug) }}" class="block text-sm font-medium text-ink hover:text-brand-forest hover:underline">
                                    {{ $announcement->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-ink-muted">Belum ada pengumuman aktif.</p>
                @endif
            </section>

            {{-- Widget Agenda Terdekat --}}
            <section class="rounded-lg border border-line bg-white p-5">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-heading text-base font-bold text-ink">Agenda Terdekat</h2>
                    <a href="{{ route('informasi.agenda.index') }}" class="text-xs font-semibold text-brand-green hover:underline">Semua</a>
                </div>
                @if($upcomingEvents->isNotEmpty())
                    <ul class="mt-3 divide-y divide-line">
                        @foreach($upcomingEvents as $event)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <p class="text-xs font-semibold text-brand-green tabular-nums">{{ $event->starts_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                <a href="{{ route('informasi.agenda.show', $event->slug) }}" class="mt-0.5 block text-sm font-medium text-ink hover:text-brand-forest hover:underline">
                                    {{ $event->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-ink-muted">Belum ada agenda terdekat.</p>
                @endif
            </section>

            {{-- Widget Kategori --}}
            <section class="rounded-lg border border-line bg-white p-5">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Kategori Berita</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach($categories as $category)
                        <li>
                            <a href="{{ route('informasi.berita.index', ['kategori' => $category->slug]) }}"
                               class="flex items-center justify-between rounded px-2 py-1.5 hover:bg-surface-alt {{ $categorySlug === $category->slug ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">
                                <span>{{ $category->name }}</span>
                                <span class="rounded bg-surface-alt px-2 py-0.5 text-xs text-ink-muted tabular-nums">{{ $category->posts_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</div>
@endsection
