@extends('layouts.public')

@section('title', ($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar').' | Portal Resmi')
@section('meta_description', 'Website Resmi Pemerintah Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat. Pusat informasi publik, profil desa, berita, pengumuman, dan agenda resmi desa.')

@if($profile?->heroMedia?->publicUrl())
    @push('styles')
        <link rel="preload"
              as="image"
              href="{{ $profile->heroMedia->publicUrl() }}"
              @if($preloadHeroSrcset = $profile->heroMedia->srcset([480, 640], 960))
                  imagesrcset="{{ $preloadHeroSrcset }}"
                  imagesizes="(max-width: 640px) 94vw, (max-width: 1024px) 90vw, 520px"
              @endif
              fetchpriority="high">
    @endpush
@endif

@section('content')
{{-- 1. Split Editorial Hero (#FFFFFF) --}}
<section class="relative bg-white border-b border-line overflow-hidden">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16">
        <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
            {{-- Foto Lanskap (Mobile di atas, Desktop di kanan 5 kol) --}}
            <div class="order-1 lg:order-2 lg:col-span-5">
                <figure class="overflow-hidden rounded-lg border border-line bg-surface-alt">
                    <div class="aspect-[16/9] lg:aspect-[16/10] w-full overflow-hidden bg-brand-mist">
                        @if($profile?->heroMedia?->publicUrl())
                            <img src="{{ $profile->heroMedia->publicUrl() }}"
                                 @if($heroSrcset = $profile->heroMedia->srcset([480, 640], 960)) srcset="{{ $heroSrcset }}" sizes="(max-width: 640px) 94vw, (max-width: 1024px) 90vw, 520px" @endif
                                 alt="{{ $profile->heroMedia->alt_text ?: 'Pemandangan '.$profile->village_name }}"
                                 width="960"
                                 height="536"
                                 fetchpriority="high"
                                 decoding="async"
                                 class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center p-6 text-center text-brand-forest">
                                <x-ui.icon name="landmark" class="w-10 h-10 mb-2 opacity-60" />
                                <p class="font-heading text-sm font-semibold">{{ $profile?->official_name ?? 'Pemerintah Desa Satriamekar' }}</p>
                                <p class="mt-1 text-xs text-ink-muted">Foto resmi lanskap desa belum diunggah</p>
                            </div>
                        @endif
                    </div>
                    @if($profile?->heroMedia?->caption)
                        <figcaption class="border-t border-line bg-surface-alt px-3.5 py-2 text-xs text-ink-muted">
                            {{ $profile->heroMedia->caption }}
                        </figcaption>
                    @endif
                </figure>
            </div>

            {{-- Blok Teks Editorial (Desktop kiri 7 kol) --}}
            <div class="relative order-2 lg:order-1 lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded bg-brand-mist px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.08em] text-brand-forest">
                    <span class="h-2 w-2 rounded-full bg-brand-paddy" aria-hidden="true"></span>
                    <span>Portal Resmi Pemerintah Desa</span>
                </div>

                <h1 class="mt-4 font-heading text-[28px] lg:text-[40px] font-bold leading-[1.2] tracking-[-0.02em] text-ink">
                    Selamat Datang di {{ $profile?->village_name ?? 'Desa Satriamekar' }}
                </h1>

                <p class="mt-4 max-w-[58ch] text-base lg:text-[17px] leading-relaxed text-ink-muted">
                    Media informasi resmi {{ $profile?->official_name ?? 'Pemerintah Desa Satriamekar' }}, Kecamatan {{ $profile?->subdistrict_name ?? 'Tambun Utara' }}, {{ $profile?->regency_name ?? 'Kabupaten Bekasi' }}. Menyajikan profil desa, kabar pembangunan, pengumuman resmi, dan data publik secara transparan.
                </p>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-ui.button :href="route('profil.sejarah')" variant="primary" size="lg" class="w-full sm:w-auto">
                        <span>Jelajahi Profil Desa</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </x-ui.button>
                    <x-ui.button :href="route('informasi.berita.index')" variant="secondary" size="lg" class="w-full sm:w-auto">
                        <span>Lihat Informasi &amp; Berita</span>
                    </x-ui.button>
                </div>

                <x-botanical.paddy-corner class="absolute -bottom-10 right-0" />
            </div>
        </div>
    </div>
</section>

{{-- 2. Pita Statistik Ringkas (#F7F8F5) --}}
<section class="bg-surface-alt border-b border-line py-10 lg:py-12">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-lg border border-line bg-white">
            <div class="grid grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-line">
                <x-cards.stat-card
                    label="Jumlah Penduduk"
                    :value="$latestSnapshot?->population_total !== null ? number_format($latestSnapshot->population_total, 0, ',', '.') : null"
                    unit="Jiwa"
                    empty-text="Belum tersedia"
                    class="border-b border-r border-line lg:border-b-0 lg:border-r-0"
                />
                <x-cards.stat-card
                    label="Kepala Keluarga"
                    :value="$latestSnapshot?->household_total !== null ? number_format($latestSnapshot->household_total, 0, ',', '.') : null"
                    unit="KK"
                    empty-text="Belum tersedia"
                    class="border-b border-line lg:border-b-0"
                />
                <x-cards.stat-card label="Luas Wilayah" :value="$profile?->area_km2 ? number_format($profile->area_km2, 2, ',', '.') : null" unit="km²" empty-text="Belum diverifikasi" class="border-r border-line lg:border-r-0" />
                @php
                    $dusunCount = (int) ($regionCounts['dusun'] ?? 0);
                    $rwCount = (int) ($regionCounts['rw'] ?? 0);
                    $rtCount = (int) ($regionCounts['rt'] ?? 0);
                    $regionLabel = ($dusunCount || $rwCount || $rtCount) ? "{$dusunCount} / {$rwCount} / {$rtCount}" : null;
                @endphp
                <x-cards.stat-card label="Dusun / RW / RT" :value="$regionLabel" empty-text="Belum tersedia" />
            </div>
            <div class="flex flex-col gap-2 border-t border-line bg-surface-alt px-4 py-3 text-xs text-ink-muted sm:flex-row sm:items-center sm:justify-between md:px-6">
                @if($latestSnapshot)
                    <p>
                        Sumber: {{ $latestSnapshot->source_note }} &bull;
                        Periode {{ $latestSnapshot->periodLabel() }} &bull;
                        Diperbarui {{ $latestSnapshot->period_date->translatedFormat('d M Y') }}
                    </p>
                @else
                    <p>Data statistik agregat belum tersedia untuk ditampilkan.</p>
                @endif
                <a href="{{ route('statistik.index') }}" class="inline-flex items-center gap-1 font-semibold text-brand-green hover:text-brand-forest hover:underline shrink-0">
                    <span>Lihat Statistik Lengkap</span>
                    <x-ui.icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    </div>
</section>

{{-- 3. Sambutan Kepala Desa (#FFFFFF) --}}
<section class="bg-white py-10 sm:py-12 lg:py-16">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        @if($greeting)
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                <div class="lg:col-span-4">
                    <div class="mx-auto max-w-[280px] lg:max-w-none overflow-hidden rounded-lg border border-line bg-brand-mist">
                        <div class="aspect-[3/4] w-full">
                            @if($greeting->photoMedia?->publicUrl())
                                <img src="{{ $greeting->photoMedia->publicUrl() }}"
                                     @if($greetingSrcset = $greeting->photoMedia->srcset([320, 480], 480)) srcset="{{ $greetingSrcset }}" sizes="(max-width: 1024px) 280px, 390px" @endif
                                     alt="{{ $greeting->photoMedia->alt_text ?: 'Potret '.$greeting->speaker_name }}"
                                     width="480"
                                     height="640"
                                     class="h-full w-full object-cover object-top"
                                     loading="lazy"
                                     decoding="async">
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center text-brand-forest">
                                    <x-ui.icon name="users" class="w-10 h-10 opacity-60" />
                                    <span class="mt-2 text-xs font-medium text-ink-muted">Potret Resmi Kepala Desa</span>
                                </div>
                            @endif
                        </div>
                        <div class="border-t border-line bg-white px-4 py-3">
                            <p class="font-heading text-base font-bold text-ink">{{ $greeting->speaker_name }}</p>
                            <p class="text-xs font-medium text-brand-green">{{ $greeting->speaker_title }}</p>
                            @if($greeting->term_label)
                                <p class="mt-0.5 text-xs text-ink-muted">{{ $greeting->term_label }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Sambutan Kepala Desa</p>
                    <h2 class="mt-2 font-heading text-xl sm:text-[26px] font-bold leading-snug text-ink">
                        {{ $greeting->headline }}
                    </h2>

                    <div class="mt-5 border-l-[3px] border-brand-paddy pl-5 editorial-prose">
                        @if($greeting->excerpt)
                            <p class="font-medium text-ink">{{ $greeting->excerpt }}</p>
                        @endif
                        {!! $greeting->body !!}
                    </div>

                    <div class="mt-6">
                        <a href="{{ route('profil.pemerintahan') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">
                            <span>Lihat Profil Pemerintahan Desa</span>
                            <x-ui.icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
        @else
            <x-ui.empty-state
                icon="file-edit"
                title="Sambutan Kepala Desa Belum Tersedia"
                description="Teks dan foto resmi sambutan Kepala Desa sedang disiapkan oleh admin pengelola konten."
                :action-href="route('profil.pemerintahan')"
                action-label="Lihat Pemerintahan Desa"
            />
        @endif
    </div>
</section>

<x-botanical.section-divider />

{{-- 4. Informasi Desa: Berita, Pengumuman, & Agenda (#F7F8F5) --}}
<section class="bg-surface-alt py-10 sm:py-12 lg:py-16 border-y border-line">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 space-y-12">
        {{-- Blok Berita --}}
        <div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Informasi Publik</p>
                    <h2 class="mt-1 font-heading text-xl sm:text-[26px] font-bold text-ink">Berita &amp; Kabar Desa Terbaru</h2>
                </div>
                <a href="{{ route('informasi.berita.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">
                    <span>Semua Berita Desa</span>
                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            @if($featuredNews)
                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {{-- Kiri 7 kol: Berita Utama --}}
                    <article class="lg:col-span-7 overflow-hidden rounded-lg border border-line bg-white flex flex-col">
                        <a href="{{ route('informasi.berita.show', $featuredNews->slug) }}"
                           aria-label="Baca berita {{ $featuredNews->title }}"
                           class="block aspect-[16/9] w-full overflow-hidden bg-brand-mist">
                            @if($featuredNews->thumbnailMedia?->publicUrl())
                                <img src="{{ $featuredNews->thumbnailMedia->publicUrl() }}"
                                     @if($featuredNewsSrcset = $featuredNews->thumbnailMedia->srcset([320, 480, 640], 720)) srcset="{{ $featuredNewsSrcset }}" sizes="(max-width: 640px) 94vw, (max-width: 1024px) 90vw, 680px" @endif
                                     alt="{{ $featuredNews->thumbnailMedia->alt_text ?: $featuredNews->title }}"
                                     width="720"
                                     height="405"
                                     class="h-full w-full object-cover"
                                     loading="lazy"
                                     decoding="async">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-brand-forest">
                                    <x-ui.icon name="newspaper" class="w-10 h-10 opacity-50" />
                                </div>
                            @endif
                        </a>
                        <div class="p-5 sm:p-6 flex-1 flex flex-col">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                @if($featuredNews->category)
                                    <span class="rounded bg-brand-mist px-2.5 py-0.5 font-semibold text-brand-forest">
                                        {{ $featuredNews->category->name }}
                                    </span>
                                @endif
                                <time datetime="{{ $featuredNews->published_at?->toIso8601String() }}" class="tabular-nums">
                                    {{ $featuredNews->published_at?->translatedFormat('d F Y') }}
                                </time>
                            </div>
                            <h3 class="mt-3 font-heading text-lg sm:text-xl font-bold leading-snug text-ink">
                                <a href="{{ route('informasi.berita.show', $featuredNews->slug) }}" class="hover:text-brand-forest hover:underline">
                                    {{ $featuredNews->title }}
                                </a>
                            </h3>
                            <p class="mt-2.5 text-[15px] leading-relaxed text-ink-muted line-clamp-3">
                                {{ $featuredNews->displayExcerpt(220) }}
                            </p>
                            <div class="mt-auto pt-4">
                                <a href="{{ route('informasi.berita.show', $featuredNews->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">
                                    <span>Baca Berita Utama</span>
                                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            </div>
                        </div>
                    </article>

                    {{-- Kanan 5 kol: 4 Berita Terbaru Ringkas --}}
                    <div class="lg:col-span-5 rounded-lg border border-line bg-white divide-y divide-line">
                        @forelse($recentNews as $post)
                            <article class="flex gap-3.5 p-4 transition-colors duration-150 hover:bg-surface-alt">
                                <a href="{{ route('informasi.berita.show', $post->slug) }}"
                                   aria-label="Baca berita {{ $post->title }}"
                                   class="h-[72px] w-[96px] shrink-0 overflow-hidden rounded border border-line bg-brand-mist">
                                    @if($post->thumbnailMedia?->publicUrl())
                                        <img src="{{ $post->thumbnailMedia->publicUrl() }}"
                                             @if($recentNewsSrcset = $post->thumbnailMedia->srcset([240, 320], 720)) srcset="{{ $recentNewsSrcset }}" sizes="(max-width: 640px) 160px, 96px" @endif
                                             alt="{{ $post->title }}"
                                             width="192"
                                             height="144"
                                             class="h-full w-full object-cover"
                                             loading="lazy"
                                             decoding="async">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-brand-forest">
                                            <x-ui.icon name="newspaper" class="w-5 h-5 opacity-60" />
                                        </div>
                                    @endif
                                </a>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 text-[11px] text-ink-muted">
                                        @if($post->category)
                                            <span class="font-semibold text-brand-green truncate">{{ $post->category->name }}</span>
                                            <span aria-hidden="true">&bull;</span>
                                        @endif
                                        <time datetime="{{ $post->published_at?->toIso8601String() }}" class="tabular-nums shrink-0">
                                            {{ $post->published_at?->translatedFormat('d M Y') }}
                                        </time>
                                    </div>
                                    <h3 class="mt-1 font-heading text-sm font-semibold leading-snug text-ink line-clamp-2">
                                        <a href="{{ route('informasi.berita.show', $post->slug) }}" class="hover:text-brand-forest hover:underline">
                                            {{ $post->title }}
                                        </a>
                                    </h3>
                                </div>
                            </article>
                        @empty
                            <div class="p-6 text-center text-sm text-ink-muted">
                                Belum ada berita tambahan lainnya yang diterbitkan.
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="mt-6">
                    <x-ui.empty-state
                        icon="newspaper"
                        title="Belum Ada Berita Terbit"
                        description="Kabar dan dokumentasi kegiatan Pemerintah Desa Satriamekar akan tampil di sini setelah diterbitkan."
                    />
                </div>
            @endif
        </div>

        {{-- Blok Pengumuman & Agenda (6+6) --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Pengumuman --}}
            <div class="lg:col-span-6 rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-line pb-3.5">
                    <h3 class="font-heading text-lg font-bold text-ink">Pengumuman Resmi</h3>
                    <a href="{{ route('informasi.pengumuman.index') }}" class="text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">Lihat Semua<span class="sr-only"> Pengumuman Resmi</span></a>
                </div>

                @if($announcements->isNotEmpty())
                    <ul class="mt-4 divide-y divide-line">
                        @foreach($announcements as $item)
                            <li class="py-3.5 first:pt-0 last:pb-0">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <x-ui.badge :tone="$item->priority->badgeTone()" :icon="$item->priority->icon()">
                                        {{ $item->priority->label() }}
                                    </x-ui.badge>
                                    @if($item->ends_at)
                                        <span class="text-xs text-ink-muted tabular-nums">Berlaku s.d. {{ $item->ends_at->translatedFormat('d M Y') }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('informasi.pengumuman.show', $item->slug) }}" class="font-heading text-[15px] font-semibold text-ink hover:text-brand-forest hover:underline">
                                    {{ $item->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-4">
                        <x-ui.empty-state icon="megaphone" title="Belum ada pengumuman aktif" description="Pengumuman resmi dari Pemerintah Desa akan ditampilkan pada bagian ini." />
                    </div>
                @endif
            </div>

            {{-- Agenda Kegiatan --}}
            <div class="lg:col-span-6 rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-line pb-3.5">
                    <h3 class="font-heading text-lg font-bold text-ink">Agenda Kegiatan Desa</h3>
                    <a href="{{ route('informasi.agenda.index') }}" class="text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">Lihat Semua<span class="sr-only"> Agenda Kegiatan Desa</span></a>
                </div>

                @if($upcomingEvents->isNotEmpty())
                    <ul class="mt-4 divide-y divide-line">
                        @foreach($upcomingEvents as $event)
                            <li class="flex items-start gap-4 py-3.5 first:pt-0 last:pb-0">
                                <div class="w-14 shrink-0 overflow-hidden rounded border border-line text-center">
                                    <div class="bg-brand-green py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                        {{ $event->starts_at->translatedFormat('M') }}
                                    </div>
                                    <div class="bg-white py-1 font-heading text-lg font-bold text-ink tabular-nums">
                                        {{ $event->starts_at->format('d') }}
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('informasi.agenda.show', $event->slug) }}" class="font-heading text-[15px] font-semibold text-ink hover:text-brand-forest hover:underline">
                                        {{ $event->title }}
                                    </a>
                                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted">
                                        <span class="inline-flex items-center gap-1 tabular-nums">
                                            <x-ui.icon name="clock" class="w-3.5 h-3.5" />
                                            {{ $event->starts_at->format('H:i') }} WIB
                                        </span>
                                        @if($event->location)
                                            <span class="inline-flex items-center gap-1">
                                                <x-ui.icon name="map-pin" class="w-3.5 h-3.5" />
                                                {{ $event->location }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-4">
                        <x-ui.empty-state icon="calendar" title="Belum ada agenda terjadwal" description="Jadwal musyawarah dan kegiatan desa akan ditampilkan di sini." />
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- 5. Potensi Desa & UMKM Unggulan (#FFFFFF) --}}
<section class="bg-white py-10 sm:py-12 lg:py-16 border-b border-line" x-data="{ tab: 'semua' }">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Ekonomi &amp; Potensi Lokal</p>
                <h2 class="mt-1 font-heading text-xl sm:text-[26px] font-bold text-ink">Potensi Desa &amp; UMKM Unggulan</h2>
            </div>

            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" @click="tab = 'semua'" :class="tab === 'semua' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink'" class="min-h-[40px] rounded border px-3.5 py-2 text-xs sm:text-sm whitespace-nowrap shrink-0">Semua</button>
                <button type="button" @click="tab = 'umkm'" :class="tab === 'umkm' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink'" class="min-h-[40px] rounded border px-3.5 py-2 text-xs sm:text-sm whitespace-nowrap shrink-0">UMKM</button>
                <button type="button" @click="tab = 'produk'" :class="tab === 'produk' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink'" class="min-h-[40px] rounded border px-3.5 py-2 text-xs sm:text-sm whitespace-nowrap shrink-0">Produk Unggulan</button>
                <button type="button" @click="tab = 'potensi'" :class="tab === 'potensi' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink'" class="min-h-[40px] rounded border px-3.5 py-2 text-xs sm:text-sm whitespace-nowrap shrink-0">Wisata &amp; Pertanian</button>
            </div>
        </div>

        @if($featuredBusinesses->isNotEmpty() || $featuredProducts->isNotEmpty() || $featuredPotentials->isNotEmpty())
            <div class="mt-6 space-y-6">
                {{-- UMKM Cards --}}
                <div x-show="tab === 'semua' || tab === 'umkm'" class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach($featuredBusinesses as $business)
                        <x-cards.umkm-card :business="$business" />
                    @endforeach
                </div>

                {{-- Produk Unggulan --}}
                @if($featuredProducts->isNotEmpty())
                    <div x-show="tab === 'produk' || (tab === 'semua' && {{ $featuredBusinesses->isEmpty() ? 'true' : 'false' }})" x-cloak class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        @foreach($featuredProducts as $product)
                            <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                                <a href="{{ route('potensi.produk.show', $product->slug) }}"
                                   aria-label="Lihat detail produk {{ $product->product_name }}"
                                   class="block aspect-[4/3] w-full bg-brand-mist overflow-hidden">
                                    @if($product->mediaAsset?->publicUrl())
                                        <img src="{{ $product->mediaAsset->publicUrl() }}"
                                             @if($productSrcset = $product->mediaAsset->srcset([240, 320, 480], 720)) srcset="{{ $productSrcset }}" sizes="(max-width: 768px) 92vw, 380px" @endif
                                             alt="{{ $product->product_name }}"
                                             width="640"
                                             height="480"
                                             class="h-full w-full object-cover"
                                             loading="lazy"
                                             decoding="async">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-brand-forest"><x-ui.icon name="store" class="w-8 h-8 opacity-60" /></div>
                                    @endif
                                </a>
                                <div class="p-4 flex flex-col flex-1">
                                    <span class="text-xs font-semibold text-brand-green">{{ $product->business?->business_name }}</span>
                                    <h3 class="mt-1 font-heading text-base font-bold text-ink">
                                        <a href="{{ route('potensi.produk.show', $product->slug) }}" class="hover:text-brand-forest hover:underline">{{ $product->product_name }}</a>
                                    </h3>
                                    @if($product->price_label)
                                        <p class="mt-1 text-sm font-semibold text-ink tabular-nums">{{ $product->price_label }}</p>
                                    @endif
                                    <div class="mt-auto pt-3 flex items-center justify-between gap-2">
                                        <a href="{{ route('potensi.produk.show', $product->slug) }}" class="text-sm font-semibold text-brand-forest hover:underline">Detail Produk<span class="sr-only"> {{ $product->product_name }}</span> &rarr;</a>
                                        <a href="{{ route('potensi.umkm.show', $product->business->slug) }}" class="text-xs font-medium text-brand-green hover:underline">Lihat Usaha<span class="sr-only"> {{ $product->product_name }}</span></a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                {{-- Potensi Desa --}}
                @if($featuredPotentials->isNotEmpty())
                    <div x-show="tab === 'potensi' || (tab === 'semua' && {{ $featuredBusinesses->isEmpty() ? 'true' : 'false' }})" x-cloak class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        @foreach($featuredPotentials as $potential)
                            <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                                <div class="aspect-[4/3] w-full bg-brand-mist overflow-hidden">
                                    @if($potential->coverMedia?->publicUrl())
                                        <img src="{{ $potential->coverMedia->publicUrl() }}"
                                             @if($potentialSrcset = $potential->coverMedia->srcset([240, 320, 480], 720)) srcset="{{ $potentialSrcset }}" sizes="(max-width: 768px) 92vw, 380px" @endif
                                             alt="{{ $potential->title }}"
                                             width="640"
                                             height="480"
                                             class="h-full w-full object-cover"
                                             loading="lazy"
                                             decoding="async">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-brand-forest"><x-ui.icon name="compass" class="w-8 h-8 opacity-60" /></div>
                                    @endif
                                </div>
                                <div class="p-4 flex flex-col flex-1">
                                    <span class="text-xs font-semibold text-brand-green">{{ $potential->category?->name }}</span>
                                    <h3 class="mt-1 font-heading text-base font-bold text-ink">{{ $potential->title }}</h3>
                                    <p class="mt-1.5 text-sm text-ink-muted line-clamp-2">{{ strip_tags($potential->description) }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="{{ route('potensi.umkm.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                        <span>Jelajahi Direktori UMKM</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('potensi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-muted hover:text-brand-forest hover:underline">
                        <span>Lihat Semua Potensi Desa</span>
                    </a>
                </div>
            </div>
        @else
            <div class="mt-6">
                <x-ui.empty-state
                    icon="store"
                    title="Data Potensi Desa & UMKM Belum Tersedia"
                    description="Direktori UMKM dan potensi unggulan desa akan tampil di sini setelah diverifikasi oleh admin."
                    :action-href="route('potensi.index')"
                    action-label="Halaman Potensi Desa"
                />
            </div>
        @endif
    </div>
</section>

{{-- 6. Dokumen Publik Pilihan (#F7F8F5) --}}
<section class="bg-surface-alt py-10 sm:py-12 lg:py-16 border-b border-line">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Keterbukaan Informasi</p>
                <h2 class="mt-1 font-heading text-xl sm:text-[26px] font-bold text-ink">Dokumen Publik Pilihan</h2>
            </div>
            <a href="{{ route('dokumen.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">
                <span>Lihat Semua Dokumen</span>
                <x-ui.icon name="arrow-right" class="w-4 h-4" />
            </a>
        </div>

        @if($featuredDocuments->isNotEmpty())
            <div class="mt-6 overflow-hidden rounded-lg border border-line bg-white divide-y divide-line">
                @foreach($featuredDocuments as $doc)
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-brand-mist text-brand-forest">
                                <x-ui.icon name="file-text" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-heading text-[15px] font-semibold text-ink">{{ $doc->title }}</h3>
                                <p class="mt-0.5 text-xs text-ink-muted tabular-nums">
                                    {{ $doc->category?->name }} &bull; Tahun {{ $doc->document_year }} &bull; {{ $doc->fileExtensionLabel() }} ({{ $doc->mediaAsset?->humanSize() }})
                                </p>
                            </div>
                        </div>
                        <x-ui.button :href="route('dokumen.unduh', $doc->slug)" variant="secondary" size="sm" class="w-full sm:w-auto shrink-0">
                            <x-ui.icon name="download" class="w-4 h-4" />
                            <span>Unduh<span class="sr-only"> {{ $doc->title }}</span></span>
                        </x-ui.button>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-6">
                <x-ui.empty-state
                    icon="file-text"
                    title="Dokumen Publik Belum Tersedia"
                    description="Peraturan desa dan dokumen informasi publik non-sensitif akan tampil setelah lulus verifikasi."
                />
            </div>
        @endif

        {{-- Ringkasan Pembangunan & Perencanaan Desa (Opsional via Pengaturan Website) --}}
        @php
            $homeDevelopmentEnabled = $developmentEnabled ?? false;
            $homeApbdesEnabled = $apbdesEnabled ?? false;
        @endphp
        @if($homeDevelopmentEnabled || $homeApbdesEnabled)
        <div class="mt-10 rounded-lg border border-line-strong bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-line pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Keterbukaan Program Desa</p>
                    <h3 class="mt-1 font-heading text-lg sm:text-xl font-bold text-ink">Pembangunan &amp; Perencanaan Desa</h3>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    @if($homeApbdesEnabled)
                        <x-ui.button :href="route('pembangunan.anggaran')" variant="secondary" size="sm" class="w-full sm:w-auto">
                            <x-ui.icon name="wallet" class="w-4 h-4" />
                            <span>APBDes &amp; Anggaran</span>
                        </x-ui.button>
                    @endif
                    @if($homeDevelopmentEnabled)
                        <x-ui.button :href="route('pembangunan.index')" variant="primary" size="sm" class="w-full sm:w-auto">
                            <span>Portal Pembangunan Desa</span>
                            <x-ui.icon name="arrow-right" class="w-4 h-4" />
                        </x-ui.button>
                    @endif
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="lg:col-span-5 space-y-3">
                    <div class="rounded-md border border-line bg-brand-paddy-soft/70 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-forest">
                            Prioritas RPJMDes {{ $currentVision ? $currentVision->period_start.' s.d. '.$currentVision->period_end : 'Berjalan' }}
                        </p>
                        @if($currentVision?->missions?->isNotEmpty())
                            <ul class="mt-2.5 space-y-2 text-xs sm:text-[13px] text-ink">
                                @foreach($currentVision->missions as $mission)
                                    <li class="flex items-start gap-2">
                                        <span class="font-heading font-bold text-brand-green tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}.</span>
                                        <span>{{ $mission->mission_text }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-xs text-ink-muted">Lihat visi, misi, dan dokumen rencana kerja pembangunan desa pada halaman Pembangunan Desa.</p>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7">
                    @if($developmentNews->isNotEmpty())
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach($developmentNews as $devPost)
                                <article class="flex flex-col rounded-md border border-line bg-surface-alt p-4">
                                    <div class="flex items-center justify-between gap-2 text-xs text-ink-muted">
                                        <span class="font-semibold text-brand-forest">{{ $devPost->category?->name ?? 'Pembangunan Desa' }}</span>
                                        <time class="tabular-nums">{{ $devPost->published_at?->translatedFormat('d M Y') }}</time>
                                    </div>
                                    <h4 class="mt-2 font-heading text-sm font-bold leading-snug text-ink">
                                        <a href="{{ route('informasi.berita.show', $devPost->slug) }}" class="hover:text-brand-forest hover:underline">
                                            {{ $devPost->title }}
                                        </a>
                                    </h4>
                                    <p class="mt-1.5 text-xs leading-relaxed text-ink-muted line-clamp-2">{{ $devPost->displayExcerpt(120) }}</p>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="flex h-full items-center rounded-md border border-dashed border-line-strong bg-surface-alt p-5 text-sm text-ink-muted">
                            Kabar kegiatan infrastruktur dan dokumen perencanaan pembangunan desa tersedia melalui halaman Pembangunan Desa.
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>
</section>

{{-- 7. Galeri Dokumentasi Kegiatan (#FFFFFF) --}}
<section class="bg-white py-10 sm:py-12 lg:py-16 border-b border-line">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Dokumentasi Resmi</p>
                <h2 class="mt-1 font-heading text-xl sm:text-[26px] font-bold text-ink">Galeri Kegiatan Desa</h2>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('galeri.video') }}" class="text-sm font-medium text-ink-muted hover:text-brand-forest hover:underline">Video Desa</a>
                <a href="{{ route('galeri.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:text-brand-forest hover:underline">
                    <span>Semua Album Galeri</span>
                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>
        </div>

        @if($galleryAlbums->isNotEmpty())
            @php
                $primaryAlbum = $galleryAlbums->first();
                $secondaryAlbums = $galleryAlbums->slice(1, 4);
            @endphp
            <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-12">
                <a href="{{ route('galeri.show', $primaryAlbum->slug) }}"
                   aria-label="Buka album galeri {{ $primaryAlbum->title }}"
                   class="lg:col-span-6 group overflow-hidden rounded-lg border border-line bg-white flex flex-col">
                    <div class="aspect-[16/10] lg:flex-1 w-full overflow-hidden bg-brand-mist">
                        @if(($primaryCover = $primaryAlbum->displayCoverMedia()) && $primaryCover->publicUrl())
                            <img src="{{ $primaryCover->publicUrl() }}"
                                 @if($primaryAlbumSrcset = $primaryCover->srcset([320, 480, 640], 720)) srcset="{{ $primaryAlbumSrcset }}" sizes="(max-width: 1024px) 94vw, 580px" @endif
                                 alt="{{ $primaryAlbum->title }}"
                                 width="720"
                                 height="450"
                                 class="h-full w-full object-cover"
                                 loading="lazy"
                                 decoding="async">
                        @else
                            <div class="flex h-full min-h-[220px] w-full items-center justify-center text-brand-forest"><x-ui.icon name="image" class="w-10 h-10 opacity-60" /></div>
                        @endif
                    </div>
                    <div class="border-t border-line p-4">
                        <p class="font-heading text-base font-bold text-ink group-hover:text-brand-forest">{{ $primaryAlbum->title }}</p>
                        @if($primaryAlbum->event_date)
                            <p class="mt-0.5 text-xs text-ink-muted tabular-nums">{{ $primaryAlbum->event_date->translatedFormat('d M Y') }}</p>
                        @endif
                    </div>
                </a>

                <div class="lg:col-span-6 grid grid-cols-2 gap-4">
                    @foreach($secondaryAlbums as $album)
                        <a href="{{ route('galeri.show', $album->slug) }}"
                           aria-label="Buka album galeri {{ $album->title }}"
                           class="group overflow-hidden rounded-lg border border-line bg-white flex flex-col">
                            <div class="aspect-[4/3] w-full overflow-hidden bg-brand-mist">
                                @if(($albumCover = $album->displayCoverMedia()) && $albumCover->publicUrl())
                                    <img src="{{ $albumCover->publicUrl() }}"
                                         @if($albumSrcset = $albumCover->srcset([240, 320, 480], 720)) srcset="{{ $albumSrcset }}" sizes="(max-width: 640px) 45vw, 290px" @endif
                                         alt="{{ $album->title }}"
                                         width="480"
                                         height="360"
                                         class="h-full w-full object-cover"
                                         loading="lazy"
                                         decoding="async">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-brand-forest"><x-ui.icon name="image" class="w-7 h-7 opacity-60" /></div>
                                @endif
                            </div>
                            <div class="border-t border-line p-3">
                                <p class="font-heading text-xs sm:text-sm font-semibold text-ink line-clamp-1 group-hover:text-brand-forest">{{ $album->title }}</p>
                                @if($album->event_date)
                                    <p class="mt-0.5 text-[11px] text-ink-muted tabular-nums">{{ $album->event_date->translatedFormat('d M Y') }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <div class="mt-6">
                <x-ui.empty-state
                    icon="image"
                    title="Galeri Dokumentasi Belum Tersedia"
                    description="Album foto kegiatan masyarakat dan pemerintahan desa akan ditampilkan setelah dipublikasikan."
                />
            </div>
        @endif
    </div>
</section>

{{-- 8. Lokasi & Kontak Kantor Desa (#F7F8F5) --}}
<section class="bg-surface-alt py-10 sm:py-12 lg:py-16">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-5 space-y-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Kantor Pemerintahan</p>
                    <h2 class="mt-1 font-heading text-xl sm:text-[26px] font-bold text-ink">Lokasi &amp; Kontak Resmi</h2>
                </div>

                <div class="rounded-lg border border-line bg-white p-5 space-y-4 text-sm">
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="map-pin" class="w-5 h-5 text-brand-green shrink-0 mt-0.5" />
                        <div>
                            <p class="font-semibold text-ink">Alamat Kantor Desa</p>
                            <p class="mt-0.5 text-ink-muted">{{ $profile?->address ?: 'Alamat kantor belum dikonfirmasi' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-ui.icon name="clock" class="w-5 h-5 text-brand-green shrink-0 mt-0.5" />
                        <div class="min-w-0 flex-1 space-y-2.5">
                            <p class="font-semibold text-ink">Jam Pelayanan</p>
                            <x-ui.office-hours-status :hours="$profile?->operational_hours_json" mode="card" />
                            @if(!empty($profile?->operational_hours_json))
                                <ul class="space-y-0.5 text-ink-muted">
                                    @foreach($profile->operational_hours_json as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-ink-muted">{{ $profile?->operational_hours_json[0] ?? 'Jam operasional belum dikonfirmasi' }}</p>
                            @endif
                        </div>
                    </div>

                    @if($boundaries->isNotEmpty())
                        <div class="border-t border-line pt-3">
                            <p class="font-semibold text-ink mb-2">Batas Wilayah</p>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                @foreach($boundaries as $boundary)
                                    <div class="rounded bg-surface-alt px-2.5 py-1.5">
                                        <span class="font-semibold text-brand-forest">{{ $boundary->direction->label() }}:</span>
                                        <span class="text-ink-muted">{{ $boundary->neighbor_name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-ui.button :href="route('kontak')" variant="primary">
                        <span>Halaman Kontak Lengkap</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </x-ui.button>
                    <x-ui.button :href="route('profil.peta')" variant="secondary">
                        <x-ui.icon name="map" class="w-4 h-4" />
                        <span>Lihat Peta Desa</span>
                    </x-ui.button>
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="overflow-hidden rounded-lg border border-line bg-white">
                    @if(\App\Models\SiteSetting::isEnabled('module_map_enabled', true) && $profile?->latitude && $profile?->longitude)
                        <x-map.village-map
                            id="home-village-map"
                            :latitude="$profile->latitude"
                            :longitude="$profile->longitude"
                            :popup-title="$profile->official_name ?? 'Kantor Desa Satriamekar'"
                            height-class="h-[260px] lg:h-[340px]"
                            :defer-until-click="true"
                        />
                    @else
                        <div class="flex h-[260px] lg:h-[340px] flex-col items-center justify-center p-6 text-center bg-brand-mist/40">
                            <x-ui.icon name="map-pin" class="w-8 h-8 text-brand-forest mb-2" />
                            <p class="font-heading text-base font-semibold text-ink">Koordinat Peta Kantor Desa Belum Dikonfirmasi</p>
                            <p class="mt-1 max-w-sm text-sm text-ink-muted">Peta interaktif OpenStreetMap akan tampil otomatis setelah koordinat resmi ditetapkan di Admin Dashboard.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
