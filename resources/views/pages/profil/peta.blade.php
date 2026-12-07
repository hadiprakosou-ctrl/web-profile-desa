@extends('pages.profil.layout', [
    'pageTitle' => 'Peta Desa',
    'pageSubtitle' => 'Peta lokasi kantor pemerintahan dan informasi batas wilayah administratif Desa Satria Mekar.',
])

@section('title', 'Peta Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <div class="overflow-hidden rounded-lg border border-line bg-white">
            @if($mapEnabled && $profile?->latitude && $profile?->longitude)
                <x-map.village-map
                    id="profile-village-map"
                    :latitude="$profile->latitude"
                    :longitude="$profile->longitude"
                    :popup-title="$profile->official_name ?? 'Kantor Desa Satria Mekar'"
                    height-class="h-[340px] lg:h-[460px]"
                    :show-poi-list="true"
                />
            @else
                <div class="flex h-[320px] flex-col items-center justify-center p-6 text-center bg-brand-mist/40">
                    <x-ui.icon name="map" class="w-10 h-10 text-brand-forest mb-2" />
                    <p class="font-heading text-base font-bold text-ink">Peta Lokasi Belum Tersedia</p>
                    <p class="mt-1 max-w-md text-sm text-ink-muted">Koordinat resmi kantor desa belum ditetapkan atau fitur peta sedang dinonaktifkan.</p>
                </div>
            @endif
        </div>
    </div>

    <aside class="lg:col-span-4 space-y-4">
        <div class="rounded-lg border border-line bg-white p-5 space-y-4">
            <h2 class="font-heading text-base font-bold text-ink">Informasi Lokasi</h2>
            <div class="text-sm space-y-2">
                <p class="font-medium text-ink">{{ $profile?->official_name ?? 'Kantor Desa Satria Mekar' }}</p>
                <p class="text-ink-muted">{{ $profile?->address ?: 'Alamat kantor belum dikonfirmasi' }}</p>
                @if($profile?->latitude && $profile?->longitude)
                    <p class="text-xs text-ink-muted tabular-nums">
                        Koordinat: {{ number_format($profile->latitude, 6) }}, {{ number_format($profile->longitude, 6) }}
                    </p>
                @endif
            </div>

            @if($profile?->latitude && $profile?->longitude)
                <x-ui.button
                    href="https://www.openstreetmap.org/?mlat={{ $profile->latitude }}&mlon={{ $profile->longitude }}#map=16/{{ $profile->latitude }}/{{ $profile->longitude }}"
                    variant="secondary"
                    size="sm"
                    target="_blank"
                    rel="noopener"
                    class="w-full"
                >
                    <x-ui.icon name="external-link" class="w-4 h-4" />
                    <span>Buka di OpenStreetMap</span>
                </x-ui.button>
            @endif
        </div>

        @if($boundaries->isNotEmpty())
            <div class="rounded-lg border border-line bg-white p-5">
                <h2 class="font-heading text-base font-bold text-ink">Batas Wilayah</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach($boundaries as $boundary)
                        <li class="flex justify-between gap-2 border-b border-line pb-2 last:border-b-0 last:pb-0">
                            <span class="font-semibold text-brand-forest">{{ $boundary->direction->label() }}</span>
                            <span class="text-right text-ink-muted">{{ $boundary->neighbor_name }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </aside>
</div>
@endsection
