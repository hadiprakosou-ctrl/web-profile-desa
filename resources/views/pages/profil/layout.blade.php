@extends('layouts.public')

@section('content')
@php
    $profilMenu = [
        ['route' => 'profil.sejarah', 'label' => 'Sejarah Desa', 'icon' => 'book-open'],
        ['route' => 'profil.geografis', 'label' => 'Geografis & Demografis', 'icon' => 'compass'],
        ['route' => 'profil.visi-misi', 'label' => 'Visi & Misi', 'icon' => 'target'],
        ['route' => 'profil.pemerintahan', 'label' => 'Pemerintahan & Perangkat', 'icon' => 'users'],
        ['route' => 'profil.wilayah', 'label' => 'Wilayah Administratif', 'icon' => 'building'],
        ['route' => 'profil.peta', 'label' => 'Peta Desa', 'icon' => 'map'],
    ];
@endphp

<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Profil Desa', 'url' => route('profil.sejarah')],
            ['label' => $pageTitle ?? 'Profil'],
        ]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold leading-tight text-ink">
            {{ $pageTitle ?? 'Profil Desa' }}
        </h1>
        @if(!empty($pageSubtitle))
            <p class="mt-2 max-w-[68ch] text-[15px] text-ink-muted">{{ $pageSubtitle }}</p>
        @endif
    </div>
</div>

{{-- Mobile & Tablet Horizontal Scrollable Submenu Strip (< 1024px) --}}
<div class="lg:hidden border-b border-line bg-white">
    <div class="mx-auto max-w-[1240px] px-4 py-2.5 overflow-x-auto">
        <nav aria-label="Submenu Profil Desa" class="flex items-center gap-2 whitespace-nowrap">
            @foreach($profilMenu as $item)
                <a href="{{ route($item['route']) }}"
                   class="inline-flex min-h-[40px] items-center gap-1.5 rounded border px-3 py-1.5 text-sm font-medium transition-colors duration-150 {{ request()->routeIs($item['route']) ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">
                    <x-ui.icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Desktop Sticky Sidebar Navigation (3 kol kiri) --}}
        @php
            $profilSidebarProfile = $profile ?? ($villageProfile ?? \App\Models\VillageProfile::current());
        @endphp
        <aside class="hidden lg:block lg:col-span-3">
            <div class="sticky top-[72px] space-y-4">
                <nav aria-label="Navigasi Profil Desa" class="rounded-lg border border-line bg-white p-3">
                    <p class="px-3.5 pt-1 pb-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-ink-muted">
                        Profil Desa
                    </p>
                    <ul class="space-y-1">
                        @foreach($profilMenu as $item)
                            @php $isActive = request()->routeIs($item['route']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   @if($isActive) aria-current="page" @endif
                                   class="flex items-center justify-between gap-2 rounded-md px-3.5 py-2.5 text-sm transition-colors duration-150 {{ $isActive ? 'bg-brand-mist text-brand-forest font-semibold' : 'font-medium text-ink-muted hover:bg-surface-alt hover:text-brand-forest' }}">
                                    <span>{{ $item['label'] }}</span>
                                    @if($isActive)
                                        <x-ui.icon name="chevron-right" class="w-4 h-4 shrink-0 text-brand-green" />
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="rounded-lg border border-line bg-white p-4 space-y-2.5 text-xs">
                    <div class="flex items-start gap-2.5">
                        <x-ui.icon name="map-pin" class="w-4 h-4 shrink-0 mt-0.5 text-brand-green" />
                        <div class="min-w-0">
                            <p class="font-heading text-[13px] font-bold text-ink">Kunjungi Kantor Desa</p>
                            <p class="mt-1 leading-relaxed text-ink-muted">
                                {{ $profilSidebarProfile?->address ?: 'Jl. Raya Pisangan, Desa Satria Mekar, Kecamatan Tambun Utara' }}
                            </p>
                        </div>
                    </div>
                    <div class="border-t border-line pt-2.5 flex items-center justify-between gap-2">
                        <span class="text-ink-muted truncate">
                            {{ $profilSidebarProfile?->operational_hours_json[0] ?? 'Senin–Jumat, 08.00–15.00 WIB' }}
                        </span>
                        <a href="{{ route('kontak') }}" class="shrink-0 font-semibold text-brand-green hover:text-brand-forest hover:underline">
                            Kontak
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Konten Utama (9 kol kanan) --}}
        <div class="lg:col-span-9 min-w-0">
            @yield('profil_content')
        </div>
    </div>
</div>
@endsection
