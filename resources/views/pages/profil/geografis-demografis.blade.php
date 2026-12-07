@extends('pages.profil.layout', [
    'pageTitle' => 'Geografis & Demografis',
    'pageSubtitle' => 'Gambaran umum letak geografis, batas wilayah administratif, dan ringkasan kependudukan agregat.',
])

@section('title', 'Geografis & Demografis | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
<div class="space-y-8">
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        {{-- Kartu Data Geografis --}}
        <section class="rounded-lg border border-line bg-white p-6">
            <h2 class="font-heading text-lg font-bold text-ink">Letak &amp; Data Wilayah</h2>
            <dl class="mt-4 divide-y divide-line text-sm">
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-ink-muted">Kecamatan</dt>
                    <dd class="font-medium text-ink text-right">{{ $profile?->subdistrict_name ?? 'Tambun Utara' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-ink-muted">Kabupaten</dt>
                    <dd class="font-medium text-ink text-right">{{ $profile?->regency_name ?? 'Kabupaten Bekasi' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-ink-muted">Provinsi</dt>
                    <dd class="font-medium text-ink text-right">{{ $profile?->province_name ?? 'Jawa Barat' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-ink-muted">Luas Wilayah</dt>
                    <dd class="font-semibold text-ink tabular-nums text-right">
                        {{ $profile?->area_km2 ? number_format($profile->area_km2, 2, ',', '.').' km²' : 'Belum tersedia' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-ink-muted">Koordinat Kantor Desa</dt>
                    <dd class="font-medium text-ink tabular-nums text-right">
                        @if($profile?->latitude && $profile?->longitude)
                            {{ number_format($profile->latitude, 5) }}, {{ number_format($profile->longitude, 5) }}
                        @else
                            Belum dikonfirmasi
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Tabel Batas Wilayah --}}
        <section class="rounded-lg border border-line bg-white p-6">
            <h2 class="font-heading text-lg font-bold text-ink">Batas Wilayah Desa</h2>
            @if($boundaries->isNotEmpty())
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs font-semibold uppercase text-ink-muted">
                                <th class="py-2.5 pr-3">Arah</th>
                                <th class="py-2.5 pr-3">Berbatasan Dengan</th>
                                <th class="py-2.5">Kecamatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($boundaries as $boundary)
                                <tr>
                                    <td class="py-3 pr-3 font-semibold text-brand-forest">{{ $boundary->direction->label() }}</td>
                                    <td class="py-3 pr-3 text-ink">{{ $boundary->neighbor_name }}</td>
                                    <td class="py-3 text-ink-muted">{{ $boundary->neighbor_subdistrict ?: 'Belum tersedia' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mt-4">
                    <x-ui.empty-state icon="compass" title="Batas Wilayah Belum Tersedia" description="Data batas utara, selatan, timur, dan barat belum diinput." />
                </div>
            @endif
        </section>
    </div>

    {{-- Ringkasan Unit Administratif & CTA Statistik --}}
    <section class="rounded-lg border border-line bg-white p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-heading text-lg font-bold text-ink">Ringkasan Wilayah &amp; Kependudukan Agregat</h2>
                @if($latestSnapshot)
                    <p class="mt-1 text-sm text-ink-muted tabular-nums">
                        Periode {{ $latestSnapshot->periodLabel() }}:
                        <strong>{{ $latestSnapshot->population_total !== null ? number_format($latestSnapshot->population_total, 0, ',', '.') : 'Belum tersedia' }}</strong> jiwa,
                        <strong>{{ $latestSnapshot->household_total !== null ? number_format($latestSnapshot->household_total, 0, ',', '.') : 'Belum tersedia' }}</strong> KK
                        &bull; {{ $unitCounts['dusun'] }} Dusun, {{ $unitCounts['rw'] }} RW, {{ $unitCounts['rt'] }} RT.
                    </p>
                @else
                    <p class="mt-1 text-sm text-ink-muted">
                        Pembagian administratif aktif tercatat: {{ $unitCounts['dusun'] }} Dusun, {{ $unitCounts['rw'] }} RW, dan {{ $unitCounts['rt'] }} RT.
                    </p>
                @endif
            </div>
            <x-ui.button :href="route('statistik.index')" variant="secondary">
                <x-ui.icon name="bar-chart-3" class="w-4 h-4" />
                <span>Buka Statistik Lengkap</span>
            </x-ui.button>
        </div>
    </section>
</div>
@endsection
