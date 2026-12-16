<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if($villageProfile?->logoMedia?->publicUrl())
        <link rel="icon" href="{{ $villageProfile->logoMedia->publicUrl() }}">
    @endif
    <title>@yield('title', ($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar').' | Portal Resmi')</title>
    <meta name="description" content="@yield('meta_description', 'Portal Resmi Pemerintah Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat.')">
    <meta property="og:title" content="@yield('og_title', View::getSection('title', $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar'))">
    <meta property="og:description" content="@yield('meta_description', 'Portal Resmi Pemerintah Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat.')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    @if(trim($__env->yieldContent('noindex')) !== 'true')
        <link rel="canonical" href="@yield('canonical', url()->current())">
        <meta property="og:url" content="@yield('canonical', url()->current())">
    @endif
    @if(!config('desa.seo.allow_indexing') || trim($__env->yieldContent('noindex')) === 'true')
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-surface text-ink antialiased"
      x-data="{ mobileDrawerOpen: false, mobileSearchOpen: false }"
      x-effect="document.body.classList.toggle('overflow-hidden', mobileDrawerOpen)">

    {{-- Skip Link (WCAG 2.1 AA) --}}
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-brand-forest focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
        Langsung ke Konten Utama
    </a>

    {{-- 4.1 Government Top Bar --}}
    <div class="bg-brand-forest text-brand-mist text-xs">
        <div class="mx-auto flex min-h-[36px] max-w-[1240px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 py-1.5">
            <p class="truncate font-medium">
                <span class="md:hidden">Situs Resmi {{ $villageProfile?->village_name ?? 'Desa Satriamekar' }}</span>
                <span class="hidden md:inline">Situs Resmi Pemerintah {{ $villageProfile?->village_name ?? 'Desa Satriamekar' }} | {{ $villageProfile?->regency_name ?? 'Kabupaten Bekasi' }}</span>
            </p>
            <div class="hidden md:flex items-center shrink-0">
                <x-ui.office-hours-status :hours="$villageProfile?->operational_hours_json" mode="topbar" />
            </div>
        </div>
        <div class="md:hidden border-t border-white/10 bg-[#081D2E]/45 px-4 py-1.5">
            <x-ui.office-hours-status :hours="$villageProfile?->operational_hours_json" mode="mobile-bar" />
        </div>
    </div>

    {{-- 4.2 Main Header Identity Row (Desktop >= 1024px) --}}
    <header class="hidden lg:block bg-surface border-b border-line">
        <div class="mx-auto flex h-[72px] max-w-[1240px] items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3.5 group">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-line bg-brand-mist overflow-hidden">
                    @if($villageProfile?->logoMedia?->publicUrl())
                        <img src="{{ $villageProfile->logoMedia->publicUrl() }}"
                             @if($logoSrcset = $villageProfile->logoMedia->srcset([96], 100)) srcset="{{ $logoSrcset }}" sizes="44px" @endif
                             alt="Logo {{ $villageProfile->official_name }}"
                             width="44"
                             height="44"
                             decoding="async"
                             class="h-full w-full object-contain p-1">
                    @else
                        <x-ui.icon name="landmark" class="w-6 h-6 text-brand-forest" />
                    @endif
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-ink-muted">
                        PEMERINTAH {{ strtoupper($villageProfile?->regency_name ?? 'KABUPATEN BEKASI') }}
                    </p>
                    <p class="font-heading text-[17px] font-bold leading-tight text-ink group-hover:text-brand-forest">
                        {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}
                    </p>
                    <p class="text-xs text-ink-muted">
                        Kecamatan {{ $villageProfile?->subdistrict_name ?? 'Tambun Utara' }}
                    </p>
                </div>
            </a>

            <div class="flex items-center gap-3">
                @if($searchEnabled)
                <form action="{{ route('pencarian') }}" method="GET" role="search" class="relative w-[280px]">
                    <label for="desktop-search" class="sr-only">Cari informasi desa</label>
                    <input
                        id="desktop-search"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari berita, informasi desa..."
                        class="h-10 w-full rounded border border-line-strong bg-white pl-3.5 pr-10 text-sm text-ink placeholder:text-ink-muted focus:border-brand-green focus:outline-none focus:ring-3 focus:ring-brand-mist"
                    >
                    <button type="submit" aria-label="Cari" class="absolute right-0 top-0 flex h-10 w-10 items-center justify-center text-ink-muted hover:text-brand-forest">
                        <x-ui.icon name="search" class="w-4 h-4" />
                    </button>
                </form>
                @endif

                <x-ui.button :href="route('kontak')" variant="primary" size="md">
                    <x-ui.icon name="phone" class="w-4 h-4" />
                    <span>Kontak Resmi</span>
                </x-ui.button>
            </div>
        </div>
    </header>

    {{-- Desktop Sticky Primary Navigation (8 Menu Phase 1) --}}
    <nav aria-label="Navigasi Utama" class="hidden lg:block sticky top-0 z-30 bg-surface border-b border-line shadow-subtle">
        <div class="mx-auto flex h-[52px] max-w-[1240px] items-center px-4 sm:px-6 lg:px-8">
            <ul class="flex items-center gap-1 text-sm font-medium text-ink">
                <li>
                    <a href="{{ route('home') }}"
                       class="relative inline-flex h-[52px] items-center px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('home') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        Beranda
                    </a>
                </li>

                {{-- Dropdown: Profil Desa --}}
                <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="relative inline-flex h-[52px] items-center gap-1 px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('profil.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        <span>Profil Desa</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 text-ink-muted" />
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute left-0 top-full w-[240px] rounded-md border border-line bg-white py-1.5 shadow-popover z-40">
                        <a href="{{ route('profil.sejarah') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.sejarah') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Sejarah Desa</a>
                        <a href="{{ route('profil.geografis') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.geografis') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Geografis &amp; Demografis</a>
                        <a href="{{ route('profil.visi-misi') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.visi-misi') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Visi &amp; Misi</a>
                        <a href="{{ route('profil.pemerintahan') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.pemerintahan') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Pemerintahan &amp; Perangkat</a>
                        <a href="{{ route('profil.wilayah') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.wilayah') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Wilayah Administratif</a>
                        <a href="{{ route('profil.peta') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('profil.peta') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Peta Desa</a>
                    </div>
                </li>

                {{-- Dropdown: Informasi Desa --}}
                <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="relative inline-flex h-[52px] items-center gap-1 px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('informasi.*', 'pembangunan.*', 'layanan.*', 'ppid.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        <span>Informasi Desa</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 text-ink-muted" />
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute left-0 top-full w-[220px] rounded-md border border-line bg-white py-1.5 shadow-popover z-40">
                        <a href="{{ route('informasi.berita.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('informasi.berita.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Berita Desa</a>
                        <a href="{{ route('informasi.pengumuman.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('informasi.pengumuman.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Pengumuman</a>
                        <a href="{{ route('informasi.agenda.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('informasi.agenda.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Agenda Kegiatan</a>
                        @if($developmentEnabled ?? false)
                            <a href="{{ route('pembangunan.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('pembangunan.index') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Pembangunan Desa</a>
                            <a href="{{ route('pembangunan.realisasi') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('pembangunan.realisasi*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Realisasi Pembangunan</a>
                        @endif
                        @if($apbdesEnabled ?? false)
                            <a href="{{ route('pembangunan.anggaran') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('pembangunan.anggaran') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">APBDes &amp; Anggaran</a>
                        @endif
                        @if($serviceGuideEnabled ?? false)
                            <a href="{{ route('layanan.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('layanan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Panduan Layanan Surat</a>
                            <a href="{{ route('ppid.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('ppid.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Portal PPID Desa</a>
                        @endif
                    </div>
                </li>

                {{-- Dropdown: Pelayanan Masyarakat --}}
                @if(($letterSubmissionEnabled ?? true) || ($complaintsEnabled ?? true) || ($serviceGuideEnabled ?? false))
                <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="relative inline-flex h-[52px] items-center gap-1 px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('pelayanan.*', 'layanan.*', 'ppid.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        <span>Pelayanan Masyarakat</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 text-ink-muted" />
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute left-0 top-full w-[250px] rounded-md border border-line bg-white py-1.5 shadow-popover z-40">
                        @if($letterSubmissionEnabled ?? true)
                            <a href="{{ route('pelayanan.surat.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('pelayanan.surat.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Pengajuan Surat Online</a>
                        @endif
                        @if($complaintsEnabled ?? true)
                            <a href="{{ route('pelayanan.pengaduan.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('pelayanan.pengaduan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Pengaduan Masyarakat</a>
                        @endif
                        @if($serviceGuideEnabled ?? false)
                            <a href="{{ route('layanan.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('layanan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Panduan Layanan Surat</a>
                            <a href="{{ route('ppid.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('ppid.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Portal PPID Desa</a>
                        @endif
                    </div>
                </li>
                @endif

                <li>
                    <a href="{{ route('statistik.index') }}"
                       class="relative inline-flex h-[52px] items-center px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('statistik.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        Statistik
                    </a>
                </li>

                {{-- Dropdown: Potensi Desa --}}
                <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="relative inline-flex h-[52px] items-center gap-1 px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('potensi.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        <span>Potensi Desa</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 text-ink-muted" />
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute left-0 top-full w-[240px] rounded-md border border-line bg-white py-1.5 shadow-popover z-40">
                        <a href="{{ route('potensi.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('potensi.index') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Ringkasan Potensi Desa</a>
                        <a href="{{ route('potensi.umkm.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('potensi.umkm.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">UMKM &amp; Produk Lokal</a>
                    </div>
                </li>

                {{-- Dropdown: Galeri --}}
                <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="relative inline-flex h-[52px] items-center gap-1 px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('galeri.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        <span>Galeri</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 text-ink-muted" />
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute left-0 top-full w-[200px] rounded-md border border-line bg-white py-1.5 shadow-popover z-40">
                        <a href="{{ route('galeri.index') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('galeri.index') || request()->routeIs('galeri.show') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Galeri Foto</a>
                        <a href="{{ route('galeri.video') }}" class="block px-3.5 py-2.5 text-sm hover:bg-surface-alt hover:text-brand-forest {{ request()->routeIs('galeri.video') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink' }}">Video Desa</a>
                    </div>
                </li>

                <li>
                    <a href="{{ route('dokumen.index') }}"
                       class="relative inline-flex h-[52px] items-center px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('dokumen.*') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        Dokumen Publik
                    </a>
                </li>

                <li>
                    <a href="{{ route('kontak') }}"
                       class="relative inline-flex h-[52px] items-center px-3 whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('kontak') ? 'font-semibold text-brand-forest after:absolute after:inset-x-3 after:bottom-0 after:h-[2px] after:bg-brand-green' : 'hover:text-brand-forest' }}">
                        Kontak
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    {{-- Mobile & Tablet Sticky Header (< 1024px) --}}
    <header class="lg:hidden sticky top-0 z-30 bg-surface border-b border-line shadow-subtle">
        <div class="flex h-[60px] items-center justify-between px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded border border-line bg-brand-mist overflow-hidden">
                    @if($villageProfile?->logoMedia?->publicUrl())
                        <img src="{{ $villageProfile->logoMedia->publicUrl() }}" alt="Logo {{ $villageProfile->village_name }}" width="36" height="36" decoding="async" class="h-full w-full object-contain p-0.5">
                    @else
                        <x-ui.icon name="landmark" class="w-5 h-5 text-brand-forest" />
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="font-heading text-[15px] font-bold leading-tight text-ink truncate">
                        {{ $villageProfile?->village_name ?? 'Desa Satriamekar' }}
                    </p>
                    <p class="text-[11px] text-ink-muted truncate">
                        Kec. {{ $villageProfile?->subdistrict_name ?? 'Tambun Utara' }}
                    </p>
                </div>
            </a>

            <div class="flex items-center gap-1 shrink-0">
                @if($searchEnabled)
                <button type="button"
                        @click="mobileSearchOpen = !mobileSearchOpen; if (mobileSearchOpen) $nextTick(() => $refs.mobileSearchInput?.focus())"
                        :aria-expanded="mobileSearchOpen"
                        aria-label="Buka pencarian"
                        class="flex h-11 w-11 items-center justify-center rounded-md text-ink hover:bg-surface-alt">
                    <x-ui.icon name="search" class="w-5 h-5" />
                </button>
                @endif
                <button type="button"
                        @click="mobileDrawerOpen = true"
                        :aria-expanded="mobileDrawerOpen"
                        aria-label="Buka menu navigasi"
                        class="hidden md:flex lg:hidden h-11 w-11 items-center justify-center rounded-md text-ink hover:bg-surface-alt">
                    <x-ui.icon name="menu" class="w-5 h-5" />
                </button>
            </div>
        </div>

        {{-- Mobile Search Overlay Bar --}}
        @if($searchEnabled)
        <div x-show="mobileSearchOpen" x-cloak class="border-t border-line bg-surface-alt px-4 py-3">
            <form action="{{ route('pencarian') }}" method="GET" role="search" class="flex gap-2">
                <label for="mobile-search-input" class="sr-only">Cari informasi desa</label>
                <input id="mobile-search-input"
                       x-ref="mobileSearchInput"
                       type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari berita atau informasi..."
                       class="min-h-[44px] flex-1 rounded border border-line-strong bg-white px-3 text-base text-ink focus:border-brand-green focus:outline-none">
                <x-ui.button type="submit" variant="primary" size="md">Cari</x-ui.button>
            </form>
        </div>
        @endif
    </header>

    {{-- Mobile & Tablet Slide-Over Drawer dari Kanan (Tanpa Blur, Daftar Teks Sederhana) --}}
    <div x-show="mobileDrawerOpen"
         x-cloak
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="mobileDrawerOpen = false"
         class="lg:hidden fixed inset-0 z-50 flex items-stretch justify-end"
         role="dialog"
         aria-modal="true"
         aria-label="Menu Navigasi Mobile">
        <div @click="mobileDrawerOpen = false" class="fixed inset-0 bg-[#081D2E]/55"></div>

        <aside x-show="mobileDrawerOpen"
               x-transition:enter="transition transform ease-out duration-250"
               x-transition:enter-start="translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition transform ease-in duration-200"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="translate-x-full"
               class="relative z-10 flex h-full w-[86vw] max-w-[360px] flex-col border-l border-line bg-white shadow-xl overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3.5 shrink-0">
                <p class="font-heading text-base font-bold text-brand-forest truncate">Menu Portal Desa</p>
                <button type="button"
                        @click="mobileDrawerOpen = false"
                        aria-label="Tutup menu"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-ink hover:bg-surface-alt hover:text-brand-forest">
                    <x-ui.icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-4 pt-3 pb-24 md:pb-6 space-y-4">
                {{-- Daftar Navigasi Utama (Pemisah Tipis & Ikon Sederhana) --}}
                <nav aria-label="Menu Utama Mobile" class="divide-y divide-line border-b border-line text-[15px]">
                    <a href="{{ route('home') }}"
                       @click="mobileDrawerOpen = false"
                       class="flex min-h-[48px] items-center justify-between py-2 {{ request()->routeIs('home') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="home" class="w-4 h-4 shrink-0 {{ request()->routeIs('home') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                            <span>Beranda</span>
                        </span>
                        <x-ui.icon name="chevron-right" class="w-4 h-4 text-ink-muted" />
                    </a>

                    <div x-data="{ open: {{ request()->routeIs('profil.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex min-h-[48px] w-full items-center justify-between py-2 {{ request()->routeIs('profil.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="landmark" class="w-4 h-4 shrink-0 {{ request()->routeIs('profil.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                                <span>Profil Desa</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="w-4 h-4 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak class="pb-2.5 pl-6.5 space-y-0.5 text-sm">
                            <a href="{{ route('profil.sejarah') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.sejarah') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Sejarah Desa</a>
                            <a href="{{ route('profil.geografis') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.geografis') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Geografis &amp; Demografis</a>
                            <a href="{{ route('profil.visi-misi') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.visi-misi') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Visi &amp; Misi</a>
                            <a href="{{ route('profil.pemerintahan') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.pemerintahan') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Pemerintahan &amp; Perangkat</a>
                            <a href="{{ route('profil.wilayah') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.wilayah') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Wilayah Administratif</a>
                            <a href="{{ route('profil.peta') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('profil.peta') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Peta Desa</a>
                        </div>
                    </div>

                    <div x-data="{ open: {{ request()->routeIs('informasi.*', 'pembangunan.*', 'layanan.*', 'ppid.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex min-h-[48px] w-full items-center justify-between py-2 {{ request()->routeIs('informasi.*', 'pembangunan.*', 'layanan.*', 'ppid.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="newspaper" class="w-4 h-4 shrink-0 {{ request()->routeIs('informasi.*', 'pembangunan.*', 'layanan.*', 'ppid.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                                <span>Informasi Desa</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="w-4 h-4 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak class="pb-2.5 pl-6.5 space-y-0.5 text-sm">
                            <a href="{{ route('informasi.berita.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('informasi.berita.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Berita Desa</a>
                            <a href="{{ route('informasi.pengumuman.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('informasi.pengumuman.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Pengumuman</a>
                            <a href="{{ route('informasi.agenda.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('informasi.agenda.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Agenda Kegiatan</a>
                            @if($developmentEnabled ?? false)
                                <a href="{{ route('pembangunan.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('pembangunan.index') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Pembangunan Desa</a>
                                <a href="{{ route('pembangunan.realisasi') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('pembangunan.realisasi*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Realisasi Pembangunan</a>
                            @endif
                            @if($apbdesEnabled ?? false)
                                <a href="{{ route('pembangunan.anggaran') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('pembangunan.anggaran') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">APBDes &amp; Anggaran</a>
                            @endif
                            @if($serviceGuideEnabled ?? false)
                                <a href="{{ route('layanan.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('layanan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Panduan Layanan Surat</a>
                                <a href="{{ route('ppid.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('ppid.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Portal PPID Desa</a>
                            @endif
                        </div>
                    </div>

                    @if(($letterSubmissionEnabled ?? true) || ($complaintsEnabled ?? true) || ($serviceGuideEnabled ?? false))
                    <div x-data="{ open: {{ request()->routeIs('pelayanan.*', 'layanan.*', 'ppid.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex min-h-[48px] w-full items-center justify-between py-2 {{ request()->routeIs('pelayanan.*', 'layanan.*', 'ppid.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="file-edit" class="w-4 h-4 shrink-0 {{ request()->routeIs('pelayanan.*', 'layanan.*', 'ppid.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                                <span>Pelayanan Masyarakat</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="w-4 h-4 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak class="pb-2.5 pl-6.5 space-y-0.5 text-sm">
                            @if($letterSubmissionEnabled ?? true)
                                <a href="{{ route('pelayanan.surat.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('pelayanan.surat.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Pengajuan Surat Online</a>
                            @endif
                            @if($complaintsEnabled ?? true)
                                <a href="{{ route('pelayanan.pengaduan.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('pelayanan.pengaduan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Pengaduan Masyarakat</a>
                            @endif
                            @if($serviceGuideEnabled ?? false)
                                <a href="{{ route('layanan.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('layanan.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Panduan Layanan Surat</a>
                                <a href="{{ route('ppid.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('ppid.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Portal PPID Desa</a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <a href="{{ route('statistik.index') }}"
                       @click="mobileDrawerOpen = false"
                       class="flex min-h-[48px] items-center justify-between py-2 {{ request()->routeIs('statistik.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="bar-chart-3" class="w-4 h-4 shrink-0 {{ request()->routeIs('statistik.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                            <span>Statistik</span>
                        </span>
                        <x-ui.icon name="chevron-right" class="w-4 h-4 text-ink-muted" />
                    </a>

                    <div x-data="{ open: {{ request()->routeIs('potensi.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex min-h-[48px] w-full items-center justify-between py-2 {{ request()->routeIs('potensi.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="store" class="w-4 h-4 shrink-0 {{ request()->routeIs('potensi.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                                <span>Potensi Desa</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="w-4 h-4 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak class="pb-2.5 pl-6.5 space-y-0.5 text-sm">
                            <a href="{{ route('potensi.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('potensi.index') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Ringkasan Potensi Desa</a>
                            <a href="{{ route('potensi.umkm.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('potensi.umkm.*') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">UMKM &amp; Produk Lokal</a>
                        </div>
                    </div>

                    <div x-data="{ open: {{ request()->routeIs('galeri.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex min-h-[48px] w-full items-center justify-between py-2 {{ request()->routeIs('galeri.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="image" class="w-4 h-4 shrink-0 {{ request()->routeIs('galeri.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                                <span>Galeri</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="w-4 h-4 text-ink-muted transition-transform duration-150" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak class="pb-2.5 pl-6.5 space-y-0.5 text-sm">
                            <a href="{{ route('galeri.index') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('galeri.index') || request()->routeIs('galeri.show') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Galeri Foto</a>
                            <a href="{{ route('galeri.video') }}" class="flex min-h-[42px] items-center rounded px-2 {{ request()->routeIs('galeri.video') ? 'bg-brand-mist font-semibold text-brand-forest' : 'text-ink-muted hover:text-brand-forest' }}">Video Desa</a>
                        </div>
                    </div>

                    <a href="{{ route('dokumen.index') }}"
                       @click="mobileDrawerOpen = false"
                       class="flex min-h-[48px] items-center justify-between py-2 {{ request()->routeIs('dokumen.*') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="file-text" class="w-4 h-4 shrink-0 {{ request()->routeIs('dokumen.*') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                            <span>Dokumen Publik</span>
                        </span>
                        <x-ui.icon name="chevron-right" class="w-4 h-4 text-ink-muted" />
                    </a>

                    <a href="{{ route('kontak') }}"
                       @click="mobileDrawerOpen = false"
                       class="flex min-h-[48px] items-center justify-between py-2 {{ request()->routeIs('kontak') ? 'font-semibold text-brand-forest' : 'font-medium text-ink hover:text-brand-forest' }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="phone" class="w-4 h-4 shrink-0 {{ request()->routeIs('kontak') ? 'text-brand-forest' : 'text-ink-muted' }}" />
                            <span>Kontak</span>
                        </span>
                        <x-ui.icon name="chevron-right" class="w-4 h-4 text-ink-muted" />
                    </a>
                </nav>

                <div class="pt-1 text-xs text-ink-muted flex items-start gap-2">
                    <x-ui.icon name="clock" class="w-4 h-4 text-ink-muted shrink-0 mt-0.5" />
                    <span>
                        <strong class="font-medium text-ink">Jam Pelayanan:</strong>
                        {{ $villageProfile?->operational_hours_json[0] ?? 'Senin - Jumat, 08.00 - 15.00 WIB' }}
                    </span>
                </div>
            </div>
        </aside>
    </div>

    {{-- Main Content --}}
    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    {{-- 4.4 Footer (Navy Identity #0F2F48 + 3px Sky Blue #4699CB top border + bottom silhouette #081D2E) --}}
    <footer class="relative bg-brand-forest text-white border-t-[3px] border-brand-paddy overflow-hidden">
        <div class="relative z-10 mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 pt-12 pb-24 md:pb-10">
            <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-12">
                {{-- Kolom 1: Identitas Desa (4 kol) --}}
                <div class="lg:col-span-4 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md bg-white p-1 overflow-hidden">
                            @if($villageProfile?->logoMedia?->publicUrl())
                                <img src="{{ $villageProfile->logoMedia->publicUrl() }}" alt="Logo {{ $villageProfile->official_name }}" width="44" height="44" loading="lazy" decoding="async" class="h-full w-full object-contain">
                            @else
                                <x-ui.icon name="landmark" class="w-6 h-6 text-brand-forest" />
                            @endif
                        </div>
                        <div>
                            <p class="font-heading text-base font-bold text-white">
                                {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}
                            </p>
                            <p class="text-xs text-[#C8E0F0]">
                                Kec. {{ $villageProfile?->subdistrict_name ?? 'Tambun Utara' }}, {{ $villageProfile?->regency_name ?? 'Kabupaten Bekasi' }}
                            </p>
                        </div>
                    </div>

                    <p class="text-sm leading-relaxed text-[#C8E0F0]">
                        {{ $villageProfile?->address ?: 'Alamat kantor desa belum diperbarui di sistem.' }}
                        @if($villageProfile?->postal_code)
                            | Kode Pos {{ $villageProfile->postal_code }}
                        @endif
                    </p>
                </div>

                {{-- Kolom 2: Profil & Informasi (3 kol) --}}
                <div class="lg:col-span-3">
                    <h2 class="font-heading text-sm font-semibold uppercase tracking-wider text-white">Profil &amp; Informasi</h2>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#C8E0F0]">
                        <li><a href="{{ route('profil.sejarah') }}" class="hover:text-white hover:underline">Sejarah Desa</a></li>
                        <li><a href="{{ route('profil.visi-misi') }}" class="hover:text-white hover:underline">Visi &amp; Misi</a></li>
                        <li><a href="{{ route('profil.pemerintahan') }}" class="hover:text-white hover:underline">Pemerintahan &amp; Perangkat</a></li>
                        <li><a href="{{ route('statistik.index') }}" class="hover:text-white hover:underline">Statistik Desa</a></li>
                        @if($developmentEnabled ?? false)
                            <li><a href="{{ route('pembangunan.index') }}" class="hover:text-white hover:underline">Pembangunan Desa</a></li>
                        @endif
                        @if($apbdesEnabled ?? false)
                            <li><a href="{{ route('pembangunan.anggaran') }}" class="hover:text-white hover:underline">APBDes &amp; Anggaran</a></li>
                        @endif
                        <li><a href="{{ route('informasi.berita.index') }}" class="hover:text-white hover:underline">Berita Desa</a></li>
                        <li><a href="{{ route('informasi.pengumuman.index') }}" class="hover:text-white hover:underline">Pengumuman Resmi</a></li>
                        @if($letterSubmissionEnabled ?? true)
                            <li><a href="{{ route('pelayanan.surat.index') }}" class="hover:text-white hover:underline">Pengajuan Surat Online</a></li>
                        @endif
                        @if($complaintsEnabled ?? true)
                            <li><a href="{{ route('pelayanan.pengaduan.index') }}" class="hover:text-white hover:underline">Pengaduan Masyarakat</a></li>
                        @endif
                        @if($serviceGuideEnabled ?? false)
                            <li><a href="{{ route('layanan.index') }}" class="hover:text-white hover:underline">Panduan Layanan Surat</a></li>
                            <li><a href="{{ route('ppid.index') }}" class="hover:text-white hover:underline">Portal PPID Desa</a></li>
                        @endif
                    </ul>
                </div>

                {{-- Kolom 3: Potensi & Publikasi (2 kol) --}}
                <div class="lg:col-span-2">
                    <h2 class="font-heading text-sm font-semibold uppercase tracking-wider text-white">Potensi &amp; Publikasi</h2>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#C8E0F0]">
                        <li><a href="{{ route('informasi.agenda.index') }}" class="hover:text-white hover:underline">Agenda Kegiatan</a></li>
                        <li><a href="{{ route('potensi.umkm.index') }}" class="hover:text-white hover:underline">Direktori UMKM</a></li>
                        <li><a href="{{ route('galeri.index') }}" class="hover:text-white hover:underline">Galeri Foto</a></li>
                        <li><a href="{{ route('dokumen.index') }}" class="hover:text-white hover:underline">Dokumen Publik</a></li>
                    </ul>
                </div>

                {{-- Kolom 4: Kontak Kantor Desa (3 kol) --}}
                <div class="lg:col-span-3">
                    <h2 class="font-heading text-sm font-semibold uppercase tracking-wider text-white">Kontak Kantor Desa</h2>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#C8E0F0]">
                        <li class="flex items-start gap-2.5">
                            <x-ui.icon name="phone" class="w-4 h-4 shrink-0 mt-0.5 text-[#80B5D6]" />
                            <span class="tabular-nums">{{ $villageProfile?->phone ?: 'Belum tersedia' }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-ui.icon name="mail" class="w-4 h-4 shrink-0 mt-0.5 text-[#80B5D6]" />
                            <span>{{ $villageProfile?->email ?: 'Belum tersedia' }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-ui.icon name="message-square" class="w-4 h-4 shrink-0 mt-0.5 text-[#80B5D6]" />
                            <span class="tabular-nums">WA: {{ $villageProfile?->whatsapp ?: 'Belum tersedia' }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-ui.icon name="clock" class="w-4 h-4 shrink-0 mt-0.5 text-[#80B5D6]" />
                            <span>
                                @if(!empty($villageProfile?->operational_hours_json))
                                    {{ $villageProfile->operational_hours_json[0] }}
                                @else
                                    Belum dikonfirmasi
                                @endif
                            </span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-3 border-t border-white/15 pt-6 text-xs text-[#C8E0F0] sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ \App\Models\SiteSetting::getValue('footer_copyright_year', 2026) }} {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}. Hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('kebijakan-privasi') }}" class="hover:text-white hover:underline">Kebijakan Privasi</a>
                    <span aria-hidden="true">&bull;</span>
                    <a href="{{ route('seo.sitemap.page') }}" class="hover:text-white hover:underline">Peta Situs</a>
                </div>
            </div>
        </div>

        <x-botanical.footer-silhouette />
    </footer>

    {{-- Mobile-Only Slim Floating Pill Bottom-Right (< 768px, 1 lapis ramping di zona jempol kanan) --}}
    <nav aria-label="Navigasi Mobile Bawah"
         class="md:hidden fixed right-4 bottom-4 z-[60] pb-[env(safe-area-inset-bottom)]">
        <button type="button"
                @click="mobileDrawerOpen = !mobileDrawerOpen"
                :aria-expanded="mobileDrawerOpen"
                aria-label="Menu Utama"
                class="inline-flex h-12 min-w-[116px] items-center justify-center gap-2 rounded-full border px-5 text-[14px] font-semibold tracking-tight backdrop-blur-md transition-all duration-150 active:scale-[0.97]"
                :class="mobileDrawerOpen
                    ? 'border-line-strong bg-white text-[#081D2E] shadow-[0_8px_20px_rgba(8,29,46,0.22)]'
                    : 'border-white/15 bg-[#081D2E]/90 text-white shadow-[0_8px_20px_rgba(8,29,46,0.28)] hover:bg-[#0F2F48]'">
            <span class="relative flex h-[18px] w-[18px] shrink-0 items-center justify-center" aria-hidden="true">
                <span class="absolute inset-0 flex items-center justify-center transition-all duration-200"
                      :class="mobileDrawerOpen ? 'opacity-0 rotate-90 scale-75' : 'opacity-100 rotate-0 scale-100'">
                    <x-ui.icon name="menu" class="h-[18px] w-[18px]" />
                </span>
                <span class="absolute inset-0 flex items-center justify-center transition-all duration-200"
                      :class="mobileDrawerOpen ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 -rotate-90 scale-75'">
                    <x-ui.icon name="x" class="h-[18px] w-[18px]" />
                </span>
            </span>
            <span x-show="!mobileDrawerOpen">Menu</span>
            <span x-show="mobileDrawerOpen" x-cloak>Tutup</span>
        </button>
    </nav>

    @stack('scripts')
</body>
</html>
