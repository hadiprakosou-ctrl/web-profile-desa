<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Panel administrasi internal {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}.">
    @if($villageProfile?->logoMedia?->publicUrl())
        <link rel="icon" href="{{ $villageProfile->logoMedia->publicUrl() }}">
    @endif
    <title>@yield('title', 'Admin Dashboard') | {{ $villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar' }}</title>

    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-surface-alt text-ink antialiased"
      x-data="{ sidebarOpen: false }"
      x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)">
    @php
        $adminUser = Auth::guard('admin')->user();
        $focusWorkspace = trim($__env->yieldContent('focus_workspace')) === 'true';
        $rawBackUrl = trim($__env->yieldContent('back_url'));
        $hasBack = $rawBackUrl !== '';
        $resolvedBackUrl = $hasBack ? \App\Support\AdminNavigation::backUrl($rawBackUrl) : '';
        $backLabel = trim($__env->yieldContent('back_label', 'Kembali'));
        $backShortLabel = trim($__env->yieldContent('back_short_label', 'Kembali'));
    @endphp

    <div class="flex min-h-screen">
        {{-- Mobile / Focus Mode Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-[#081D2E]/55 {{ $focusWorkspace ? '' : 'lg:hidden' }}"></div>

        {{-- Fixed Left Sidebar (256px) --}}
        <aside x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full {{ $focusWorkspace ? '' : 'lg:translate-x-0' }}'"
               class="fixed inset-y-0 left-0 z-50 flex w-[256px] shrink-0 flex-col border-r border-line bg-white transition-transform duration-150 {{ $focusWorkspace ? '' : 'lg:static' }}">
            <div class="flex h-[60px] items-center justify-between border-b border-line px-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded border border-line bg-brand-mist">
                        <img src="{{ $villageProfile?->logoMedia?->publicUrl() ?: asset('images/real/logo-kabupaten-bekasi.webp') }}"
                             alt="Logo Pemerintah Kabupaten Bekasi"
                             width="36"
                             height="36"
                             decoding="async"
                             class="h-full w-full object-contain p-0.5">
                    </div>
                    <div class="min-w-0">
                        <p class="font-heading text-sm font-bold text-ink truncate">Admin Portal Desa</p>
                        <p class="text-[11px] text-ink-muted truncate">{{ $villageProfile?->village_name ?? 'Desa Satriamekar' }}</p>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="{{ $focusWorkspace ? '' : 'lg:hidden' }} flex h-9 w-9 items-center justify-center rounded text-ink-muted hover:bg-surface-alt" aria-label="Tutup sidebar">
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <nav aria-label="Menu Admin" class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-sm">
                <div>
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Ringkasan</p>
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                        <x-ui.icon name="layout-dashboard" class="w-4 h-4 shrink-0" />
                        <span>Dashboard</span>
                    </a>
                </div>

                <div>
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Profil &amp; Kelembagaan</p>
                    <div class="space-y-0.5">
                        @if($adminUser?->can('village_profile.manage'))
                            <a href="{{ route('admin.profil.edit') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.profil.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="building" class="w-4 h-4 shrink-0" />
                                <span>Identitas &amp; Profil</span>
                            </a>
                        @endif

                        @if($adminUser?->hasAnyPermission(['greetings.manage', 'greetings.publish']))
                            <a href="{{ route('admin.sambutan.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.sambutan.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="file-edit" class="w-4 h-4 shrink-0" />
                                <span>Sambutan Kades</span>
                            </a>
                        @endif

                        @if($adminUser?->can('village_profile.manage'))
                            <a href="{{ route('admin.sejarah.edit') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.sejarah.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="book-open" class="w-4 h-4 shrink-0" />
                                <span>Sejarah Desa</span>
                            </a>
                            <a href="{{ route('admin.visi-misi.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.visi-misi.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="target" class="w-4 h-4 shrink-0" />
                                <span>Visi &amp; Misi</span>
                            </a>
                        @endif

                        @if($adminUser?->can('officials.manage'))
                            <a href="{{ route('admin.perangkat.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.perangkat.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="users" class="w-4 h-4 shrink-0" />
                                <span>Perangkat Desa</span>
                            </a>
                        @endif

                        @if($adminUser?->can('regions.manage'))
                            <a href="{{ route('admin.wilayah.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.wilayah.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="map" class="w-4 h-4 shrink-0" />
                                <span>Wilayah &amp; Batas</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div>
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Informasi Desa</p>
                    <div class="space-y-0.5">
                        @if($adminUser?->hasAnyPermission(['news.view', 'news.create', 'news.update', 'news.review', 'news.publish']))
                            <a href="{{ route('admin.berita.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.berita.index', 'admin.berita.create', 'admin.berita.edit') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="newspaper" class="w-4 h-4 shrink-0" />
                                <span>Berita Desa</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['news.create', 'news.update', 'news.publish']))
                            <a href="{{ route('admin.berita.kategori.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.berita.kategori.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="file-text" class="w-4 h-4 shrink-0" />
                                <span>Kategori Berita</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['announcements.manage', 'announcements.publish']))
                            <a href="{{ route('admin.pengumuman.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.pengumuman.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="megaphone" class="w-4 h-4 shrink-0" />
                                <span>Pengumuman</span>
                            </a>
                        @endif
                        @if($adminUser?->can('events.manage'))
                            <a href="{{ route('admin.agenda.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.agenda.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="calendar" class="w-4 h-4 shrink-0" />
                                <span>Agenda Kegiatan</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['services.view', 'services.manage', 'services.publish']))
                            <a href="{{ route('admin.layanan.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.layanan.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="book-open" class="w-4 h-4 shrink-0" />
                                <span>Panduan Layanan Surat</span>
                            </a>
                            <a href="{{ route('admin.ppid.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.ppid.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="shield-check" class="w-4 h-4 shrink-0" />
                                <span>Portal PPID Desa</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if($adminUser?->hasAnyPermission(['letters.view', 'letters.verify', 'letters.approve', 'letters.templates', 'complaints.view', 'complaints.manage', 'complaints.publish']))
                    <div class="pt-3 border-t border-stroke-soft">
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-soft">Pelayanan Warga &amp; Surat</p>
                        <div class="mt-1.5 space-y-1">
                            @if($adminUser?->hasAnyPermission(['letters.view', 'letters.verify', 'letters.approve']))
                                <a href="{{ route('admin.surat.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.surat.index', 'admin.surat.show') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="file-text" class="w-4 h-4 shrink-0" />
                                    <span>Pengajuan Surat Warga</span>
                                </a>
                            @endif
                            @if($adminUser?->hasAnyPermission(['letters.templates']))
                                <a href="{{ route('admin.surat.templates.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.surat.templates.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="file-edit" class="w-4 h-4 shrink-0" />
                                    <span>Template 12 Surat</span>
                                </a>
                            @endif
                            @if($adminUser?->hasAnyPermission(['complaints.view', 'complaints.manage', 'complaints.publish']))
                                <a href="{{ route('admin.pengaduan.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.pengaduan.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="message-square" class="w-4 h-4 shrink-0" />
                                    <span>Pengaduan Masyarakat</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <div>
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Statistik, Potensi, &amp; Data</p>
                    <div class="space-y-0.5">
                        @if($adminUser?->hasAnyPermission(['statistics.view', 'statistics.create', 'statistics.update', 'statistics.review', 'statistics.publish']))
                            <a href="{{ route('admin.statistik.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.statistik.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="bar-chart-3" class="w-4 h-4 shrink-0" />
                                <span>Statistik Agregat</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['budgets.view', 'budgets.create', 'budgets.update', 'budgets.review', 'budgets.publish']))
                            <a href="{{ route('admin.anggaran.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.anggaran.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="wallet" class="w-4 h-4 shrink-0" />
                                <span>Penggunaan Anggaran (APBDes)</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['works.view', 'works.create', 'works.update', 'works.review', 'works.publish']))
                            <a href="{{ route('admin.pembangunan.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.pembangunan.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="building" class="w-4 h-4 shrink-0" />
                                <span>Realisasi Pembangunan</span>
                            </a>
                        @endif
                        @if($adminUser?->can('potential.manage'))
                            <a href="{{ route('admin.potensi.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.potensi.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="compass" class="w-4 h-4 shrink-0" />
                                <span>Potensi Desa</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['umkm.manage', 'umkm.publish']))
                            <a href="{{ route('admin.umkm.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.umkm.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="store" class="w-4 h-4 shrink-0" />
                                <span>Direktori UMKM</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['imports.view', 'imports.create', 'imports.preview', 'imports.commit']))
                            <a href="{{ route('admin.impor.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.impor.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="file-text" class="w-4 h-4 shrink-0" />
                                <span>Impor Excel / CSV</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div>
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Galeri &amp; Dokumen</p>
                    <div class="space-y-0.5">
                        @if($adminUser?->can('gallery.manage'))
                            <a href="{{ route('admin.galeri.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.galeri.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="image" class="w-4 h-4 shrink-0" />
                                <span>Galeri Foto</span>
                            </a>
                        @endif
                        @if($adminUser?->can('videos.manage'))
                            <a href="{{ route('admin.video.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.video.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="eye" class="w-4 h-4 shrink-0" />
                                <span>Video Desa</span>
                            </a>
                        @endif
                        @if($adminUser?->hasAnyPermission(['documents.view', 'documents.upload', 'documents.review', 'documents.publish']))
                            <a href="{{ route('admin.dokumen.index') }}"
                               class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.dokumen.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                <x-ui.icon name="download" class="w-4 h-4 shrink-0" />
                                <span>Dokumen Publik</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if($adminUser?->hasAnyPermission(['users.manage', 'roles.manage', 'permissions.manage', 'settings.manage', 'audit_logs.view']))
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Administrasi Sistem</p>
                        <div class="space-y-0.5">
                            @if($adminUser?->can('users.manage'))
                                <a href="{{ route('admin.pengguna.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.pengguna.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="users" class="w-4 h-4 shrink-0" />
                                    <span>Akun Admin</span>
                                </a>
                            @endif
                            @if($adminUser?->hasAnyPermission(['roles.manage', 'permissions.manage']))
                                <a href="{{ route('admin.peran.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.peran.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="key-round" class="w-4 h-4 shrink-0" />
                                    <span>Role &amp; Permission</span>
                                </a>
                            @endif
                            @if($adminUser?->can('settings.manage'))
                                <a href="{{ route('admin.pengaturan.edit') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.pengaturan.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="shield-check" class="w-4 h-4 shrink-0" />
                                    <span>Pengaturan Situs</span>
                                </a>
                            @endif
                            @if($adminUser?->can('audit_logs.view'))
                                <a href="{{ route('admin.audit-log.index') }}"
                                   class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.audit-log.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                                    <x-ui.icon name="file-text" class="w-4 h-4 shrink-0" />
                                    <span>Audit Log</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($adminUser?->hasAnyPermission(['contact_messages.view', 'contact_messages.manage']))
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Komunikasi</p>
                        <a href="{{ route('admin.kontak.index') }}"
                           class="flex items-center gap-2.5 rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.kontak.*') ? 'bg-brand-mist text-brand-forest font-semibold' : 'text-ink hover:bg-surface-alt' }}">
                            <x-ui.icon name="message-square" class="w-4 h-4 shrink-0" />
                            <span>Pesan Kontak</span>
                        </a>
                    </div>
                @endif
            </nav>
        </aside>

        {{-- Right Pane --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top Utility Bar (Sticky) --}}
            <header class="sticky top-0 z-20 flex min-h-[60px] flex-wrap items-center justify-between gap-2 border-b border-line bg-white px-4 py-2 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                    @if($focusWorkspace)
                        <button type="button" @click="sidebarOpen = !sidebarOpen" class="inline-flex min-h-[38px] shrink-0 items-center gap-2 rounded border border-line px-2.5 sm:px-3 text-xs font-semibold text-ink hover:bg-surface-alt" aria-label="Buka menu admin">
                            <x-ui.icon name="menu" class="w-4 h-4" />
                            <span class="hidden sm:inline">Menu Admin</span>
                        </button>
                    @else
                        <button type="button" @click="sidebarOpen = true" class="lg:hidden flex h-10 w-10 shrink-0 items-center justify-center rounded border border-line text-ink hover:bg-surface-alt" aria-label="Buka sidebar">
                            <x-ui.icon name="menu" class="w-5 h-5" />
                        </button>
                    @endif

                    @if($hasBack)
                        <a href="{{ $resolvedBackUrl }}"
                           aria-label="{{ $backLabel }}"
                           class="inline-flex min-h-[38px] shrink-0 items-center gap-1.5 rounded-md border border-line bg-surface-alt/80 px-2.5 sm:px-3 text-xs font-semibold text-ink transition-colors hover:border-brand-green hover:bg-brand-mist hover:text-brand-forest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-green">
                            <x-ui.icon name="arrow-left" class="h-4 w-4 shrink-0" />
                            <span class="hidden sm:inline">{{ $backLabel }}</span>
                            <span class="sm:hidden">{{ $backShortLabel }}</span>
                        </a>
                        <span class="hidden sm:inline text-line-strong" aria-hidden="true">/</span>
                    @endif

                    @hasSection('header_breadcrumb')
                        <div class="min-w-0 truncate text-xs sm:text-sm text-ink-muted">
                            @yield('header_breadcrumb')
                        </div>
                    @else
                        <h1 class="font-heading text-sm sm:text-base lg:text-lg font-bold text-ink truncate">@yield('page_title', 'Dashboard')</h1>
                    @endif

                    @hasSection('header_badges')
                        <div class="hidden md:flex items-center gap-1.5 shrink-0">
                            @yield('header_badges')
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    @yield('header_actions')
                    <div class="hidden xl:block text-right">
                        <p class="text-xs font-semibold text-ink">{{ $adminUser?->name }}</p>
                        <p class="text-[11px] text-ink-muted">{{ $adminUser?->getRoleNames()->implode(', ') ?: 'Admin' }}</p>
                    </div>
                    <x-ui.button :href="route('home')" variant="neutral" size="sm" target="_blank" rel="noopener" aria-label="Lihat Website Publik">
                        <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                        <span class="{{ $hasBack ? 'hidden xl:inline' : 'hidden sm:inline' }}">Lihat Website</span>
                    </x-ui.button>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <x-ui.button type="submit" variant="neutral" size="sm" aria-label="Keluar dari Admin">
                            <x-ui.icon name="log-out" class="w-3.5 h-3.5" />
                            <span class="{{ $hasBack ? 'hidden xl:inline' : 'hidden sm:inline' }}">Keluar</span>
                        </x-ui.button>
                    </form>
                </div>
            </header>

            {{-- Content Canvas --}}
            <main class="flex-1 p-4 sm:p-6">
                <div class="mx-auto max-w-[1200px] space-y-5">
                    @if(session('success'))
                        <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
                    @endif

                    @if($errors->any())
                        <x-ui.alert tone="danger" title="Terjadi kesalahan validasi">
                            <ul class="list-disc pl-4 space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
