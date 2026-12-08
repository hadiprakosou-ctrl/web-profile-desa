@props([
    'id',
    'latitude',
    'longitude',
    'popupTitle' => 'Kantor Desa Satria Mekar',
    'heightClass' => 'h-[300px] lg:h-[400px]',
    'showLegend' => true,
    'fitBoundary' => true,
    'showPois' => true,
    'showPoiList' => false,
    'deferUntilClick' => false,
])

@php
    $customGeoJsonRaw = \App\Models\SiteSetting::getValue('village_boundary_geojson');
    $boundaryGeoJson = null;

    if (is_string($customGeoJsonRaw) && trim($customGeoJsonRaw) !== '') {
        $decoded = json_decode($customGeoJsonRaw, true);
        if (is_array($decoded) && isset($decoded['type'])) {
            $boundaryGeoJson = $decoded;
        }
    }

    if ($boundaryGeoJson === null && is_file(public_path('geojson/satriamekar-boundary.geojson'))) {
        $decodedDefault = json_decode((string) file_get_contents(public_path('geojson/satriamekar-boundary.geojson')), true);
        if (is_array($decodedDefault) && isset($decodedDefault['type'])) {
            $boundaryGeoJson = $decodedDefault;
        }
    }

    $pois = [];
    if ($showPois && is_file(public_path('geojson/satriamekar-pois.json'))) {
        $decodedPois = json_decode((string) file_get_contents(public_path('geojson/satriamekar-pois.json')), true);
        if (is_array($decodedPois)) {
            $pois = array_map(function (array $poi) use ($latitude, $longitude, $popupTitle) {
                if (! empty($poi['is_primary'])) {
                    $poi['lat'] = (float) $latitude;
                    $poi['lng'] = (float) $longitude;
                    $poi['name'] = $popupTitle ?: ($poi['name'] ?? 'Kantor Desa Satriamekar');
                }
                return $poi;
            }, $decodedPois);
        }
    }

    $poiCategories = [
        'all' => ['label' => 'Lihat Semua', 'color' => '#0F2F48'],
        'pemerintahan' => ['label' => 'Pemerintahan', 'color' => '#0F2F48'],
        'pendidikan' => ['label' => 'Pendidikan', 'color' => '#B45309'],
        'kesehatan' => ['label' => 'Kesehatan', 'color' => '#1F5E34'],
        'ibadah' => ['label' => 'Tempat Ibadah', 'color' => '#185480'],
        'ekonomi' => ['label' => 'Ekonomi / UMKM', 'color' => '#1D74B7'],
        'kawasan' => ['label' => 'Kawasan & Ruang Publik', 'color' => '#0E7490'],
    ];

    $googleMapsUrl = sprintf(
        'https://www.google.com/maps/search/?api=1&query=%s,%s',
        (float) $latitude,
        (float) $longitude
    );
@endphp

<div class="relative" data-village-map-root="{{ $id }}">
    {{-- Toolbar Pencarian & Filter Interest Point (Gaya GIS Pemerintah Modern) --}}
    @if($showPois && !empty($pois))
        <div class="border-b border-line bg-white px-3.5 py-3 space-y-2.5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                    <input type="search"
                           data-poi-search="{{ $id }}"
                           placeholder="Telusuri peta (mis. Kantor Desa, SDN, Klinik, Masjid)..."
                           aria-label="Telusuri titik lokasi di peta desa"
                           class="min-h-[40px] w-full rounded-md border border-line-strong bg-surface pl-9 pr-3 text-xs sm:text-sm text-ink placeholder:text-ink-muted focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-mist">
                </div>

                <div class="sm:w-[220px] shrink-0">
                    <label for="poi-category-{{ $id }}" class="sr-only">Filter kategori titik lokasi</label>
                    <select id="poi-category-{{ $id }}"
                            data-poi-category="{{ $id }}"
                            class="min-h-[40px] w-full rounded-md border border-line-strong bg-white px-3 text-xs sm:text-sm font-medium text-ink focus:border-brand-green focus:outline-none focus:ring-2 focus:ring-brand-mist">
                        @foreach($poiCategories as $catKey => $catMeta)
                            @php
                                $catCount = $catKey === 'all'
                                    ? count($pois)
                                    : count(array_filter($pois, fn ($p) => ($p['category'] ?? '') === $catKey));
                            @endphp
                            @if($catKey === 'all' || $catCount > 0)
                                <option value="{{ $catKey }}">{{ $catMeta['label'] }} ({{ $catCount }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 text-[11px] text-ink-muted">
                <span data-poi-status="{{ $id }}">Menampilkan {{ count($pois) }} titik lokasi penting di wilayah Desa Satriamekar</span>
                <button type="button"
                        data-poi-reset="{{ $id }}"
                        class="hidden font-semibold text-brand-green hover:text-brand-forest hover:underline">
                    Reset Filter
                </button>
            </div>
        </div>
    @endif

    {{-- Kontainer Peta (Isolated Stacking Context agar z-index kontrol Leaflet tetap aman di bawah mobile bottom bar z-40) --}}
    <div class="relative isolate z-0">
        <div id="{{ $id }}" class="{{ $heightClass }} w-full bg-surface-alt z-0">
            <div data-map-placeholder="{{ $id }}" class="flex h-full w-full flex-col items-center justify-center gap-2.5 px-4 text-center text-xs text-ink-muted">
                <x-ui.icon name="map-pin" class="h-6 w-6 text-brand-green/80" />
                @if($deferUntilClick)
                    <p class="max-w-xs font-medium text-ink">Peta interaktif wilayah &amp; {{ count($pois) }} titik lokasi Desa Satriamekar</p>
                    <button type="button"
                            data-map-load-btn="{{ $id }}"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-md bg-brand-forest px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-green">
                        <x-ui.icon name="map" class="h-3.5 w-3.5" />
                        <span>Muat Peta Interaktif</span>
                    </button>
                @else
                    <span>Peta interaktif wilayah desa akan dimuat otomatis saat digulir</span>
                @endif
            </div>
        </div>

        {{-- Kontrol Mengambang Basemap & Fokus Wilayah (Gaya Modern GIS) --}}
        <div class="pointer-events-none absolute bottom-3 left-3 z-[450] flex flex-wrap items-center gap-2">
            <div class="pointer-events-auto inline-flex items-center rounded-md border border-line bg-white/95 p-0.5 shadow-subtle backdrop-blur-sm">
                <button type="button"
                        data-basemap-btn="{{ $id }}"
                        data-basemap="street"
                        class="rounded px-2.5 py-1 text-[11px] font-semibold bg-brand-forest text-white transition-colors">
                    Peta Jalan
                </button>
                <button type="button"
                        data-basemap-btn="{{ $id }}"
                        data-basemap="satellite"
                        class="rounded px-2.5 py-1 text-[11px] font-medium text-ink-muted hover:text-ink transition-colors">
                    Citra Satelit
                </button>
            </div>

            <button type="button"
                    data-fit-boundary="{{ $id }}"
                    title="Fokus ke seluruh batas wilayah Desa Satriamekar"
                    aria-label="Fokus ke seluruh batas wilayah Desa Satriamekar"
                    class="pointer-events-auto inline-flex h-[30px] items-center gap-1 rounded-md border border-line bg-white/95 px-2.5 text-[11px] font-medium text-ink shadow-subtle backdrop-blur-sm hover:bg-brand-mist hover:text-brand-forest">
                <x-ui.icon name="target" class="h-3.5 w-3.5 text-brand-green" />
                <span class="hidden sm:inline">Fokus Wilayah</span>
            </button>
        </div>
    </div>

    {{-- Legenda Batas Wilayah, Kategori POI, & Tombol Rute Google Maps --}}
    @if($showLegend || $boundaryGeoJson)
        <div class="flex flex-col gap-3 border-t border-line bg-surface-alt px-3.5 py-3 text-xs text-ink-muted sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                @if($showLegend && $boundaryGeoJson)
                    <span class="inline-flex items-center gap-1.5 font-medium text-ink">
                        <span class="inline-block h-3 w-4 rounded-xs border-2 border-dashed border-[#185480] bg-[#4699CB]/20" aria-hidden="true"></span>
                        <span>Batas Wilayah Desa (Kemendagri)</span>
                    </span>
                @endif
                @if($showLegend && $boundaryGeoJson)
                    <label class="inline-flex items-center gap-1.5 font-medium text-brand-forest cursor-pointer select-none">
                        <input type="checkbox"
                               data-boundary-toggle="{{ $id }}"
                               checked
                               class="h-3.5 w-3.5 rounded border-line-strong text-brand-green focus:ring-brand-green">
                        <span>Tampilkan Garis Wilayah</span>
                    </label>
                @endif
                @if($showPois && !empty($pois))
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px]">
                        @foreach($poiCategories as $catKey => $catMeta)
                            @if($catKey !== 'all')
                                <span class="inline-flex items-center gap-1">
                                    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $catMeta['color'] }}" aria-hidden="true"></span>
                                    <span>{{ $catMeta['label'] }}</span>
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <a href="{{ $googleMapsUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex min-h-[38px] shrink-0 items-center justify-center gap-1.5 rounded border border-brand-green bg-white px-3.5 py-1.5 text-xs font-semibold text-brand-forest transition-colors duration-150 hover:bg-brand-green hover:text-white">
                <x-ui.icon name="map-pin" class="h-3.5 w-3.5 shrink-0" />
                <span>Buka Rute di Google Maps</span>
                <x-ui.icon name="external-link" class="h-3 w-3 shrink-0" />
            </a>
        </div>
    @endif

    {{-- Daftar Interaktif Interest Point (Tampil di halaman Peta Desa) --}}
    @if($showPoiList && $showPois && !empty($pois))
        <div class="border-t border-line bg-white p-4">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h3 class="font-heading text-sm font-bold text-ink">Daftar Titik Lokasi Penting (Interest Points)</h3>
                <span class="text-xs text-ink-muted">Klik kartu untuk menyorot lokasi di peta</span>
            </div>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2" data-poi-list="{{ $id }}">
                @foreach($pois as $poi)
                    @php $catColor = $poiCategories[$poi['category'] ?? '']['color'] ?? '#185480'; @endphp
                    <button type="button"
                            data-poi-card="{{ $id }}"
                            data-poi-id="{{ $poi['id'] }}"
                            class="flex items-start gap-3 rounded-md border border-line bg-surface-alt/70 p-3 text-left transition-colors duration-150 hover:border-brand-green hover:bg-brand-mist/45">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-white" style="background-color: {{ $catColor }}" aria-hidden="true">
                            <span class="h-2 w-2 rounded-full bg-white"></span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[11px] font-semibold uppercase tracking-wide" style="color: {{ $catColor }}">
                                {{ $poi['category_label'] ?? 'Lokasi' }}
                            </span>
                            <p class="mt-0.5 font-heading text-[13px] font-bold text-ink leading-snug">{{ $poi['name'] }}</p>
                            @if(!empty($poi['address']))
                                <p class="mt-0.5 text-xs text-ink-muted line-clamp-1">{{ $poi['address'] }}</p>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>

@once
    @push('styles')
        <style>
            .poi-pin-wrap {
                background: transparent;
                border: 0;
            }
            .poi-pin-badge {
                display: flex;
                flex-direction: column;
                align-items: center;
                transform: translate(-50%, -50%);
            }
            .poi-pin-circle {
                width: 30px;
                height: 30px;
                border-radius: 9999px;
                border: 2.5px solid #ffffff;
                box-shadow: 0 4px 12px rgba(8, 29, 46, 0.3);
                display: flex;
                align-items: center;
                justify-content: center;
                color: #ffffff;
                transition: transform 0.15s ease;
            }
            .poi-pin-badge:hover .poi-pin-circle {
                transform: scale(1.1);
            }
            .poi-pin-label {
                margin-top: 3px;
                padding: 2px 8px;
                border-radius: 9999px;
                background: #0F2F48;
                color: #ffffff;
                font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
                font-size: 11px;
                font-weight: 600;
                line-height: 1.25;
                white-space: nowrap;
                box-shadow: 0 2px 8px rgba(8, 29, 46, 0.28);
                border: 1px solid rgba(255, 255, 255, 0.35);
            }
        </style>
    @endpush
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            window.__loadLeafletAssets = window.__loadLeafletAssets || function () {
                if (typeof L !== 'undefined') {
                    return Promise.resolve();
                }
                if (window.__leafletAssetsPromise) {
                    return window.__leafletAssetsPromise;
                }

                window.__leafletAssetsPromise = new Promise((resolve, reject) => {
                    if (!document.querySelector('link[data-leaflet-css]')) {
                        const css = document.createElement('link');
                        css.rel = 'stylesheet';
                        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                        css.crossOrigin = '';
                        css.dataset.leafletCss = '1';
                        document.head.appendChild(css);
                    }

                    const existingScript = document.querySelector('script[data-leaflet-js]');
                    if (existingScript) {
                        existingScript.addEventListener('load', () => resolve(), { once: true });
                        existingScript.addEventListener('error', reject, { once: true });
                        return;
                    }

                    const script = document.createElement('script');
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.crossOrigin = '';
                    script.async = true;
                    script.dataset.leafletJs = '1';
                    script.onload = () => resolve();
                    script.onerror = (err) => reject(err);
                    document.body.appendChild(script);
                });

                return window.__leafletAssetsPromise;
            };

            window.mountVillageBoundaryMap = function (config) {
                const container = document.getElementById(config.id);
                if (!container || container.dataset.mapMounted === '1' || typeof L === 'undefined') return;
                container.dataset.mapMounted = '1';
                container.innerHTML = '';

                const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                });

                const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    attribution: 'Citra &copy; Esri',
                    maxZoom: 19
                });

                const map = L.map(container, {
                    layers: [osmLayer],
                    zoomControl: false
                }).setView([config.lat, config.lng], 14);

                L.control.zoom({ position: 'topright' }).addTo(map);

                let boundaryLayer = null;
                let currentBasemap = 'street';
                const updateBoundaryStyle = () => {
                    if (!boundaryLayer) return;
                    const isSat = currentBasemap === 'satellite';
                    boundaryLayer.setStyle({
                        color: isSat ? '#FFFFFF' : '#185480',
                        weight: 2.5,
                        opacity: 0.95,
                        dashArray: isSat ? '' : '6 4',
                        fillColor: isSat ? '#4699CB' : '#4699CB',
                        fillOpacity: isSat ? 0.18 : 0.14
                    });
                };

                if (config.geoJson) {
                    boundaryLayer = L.geoJSON(config.geoJson, {
                        style: {
                            color: '#185480',
                            weight: 2.5,
                            opacity: 0.95,
                            dashArray: '6 4',
                            fillColor: '#4699CB',
                            fillOpacity: 0.14
                        },
                        onEachFeature: (feature, layer) => {
                            const props = feature?.properties || {};
                            const title = String(props.name || 'Batas Wilayah Desa Satriamekar');
                            const note = String(props.note || '');
                            const wrap = document.createElement('div');
                            wrap.style.maxWidth = '230px';
                            wrap.style.fontSize = '12px';
                            wrap.style.lineHeight = '1.45';
                            const strong = document.createElement('strong');
                            strong.textContent = title;
                            wrap.appendChild(strong);
                            if (note) {
                                const p = document.createElement('p');
                                p.style.margin = '4px 0 0';
                                p.style.color = '#4A6073';
                                p.textContent = note;
                                wrap.appendChild(p);
                            }
                            layer.bindPopup(wrap);
                        }
                    }).addTo(map);

                    if (config.fitBoundary && boundaryLayer.getBounds().isValid()) {
                        map.fitBounds(boundaryLayer.getBounds(), { padding: [26, 26], maxZoom: 15 });
                    }
                }

                // Category visuals (trusted internal constants only)
                const categoryColors = {
                    pemerintahan: '#0F2F48',
                    pendidikan: '#B45309',
                    kesehatan: '#1F5E34',
                    ibadah: '#185480',
                    ekonomi: '#1D74B7',
                    kawasan: '#0E7490'
                };
                const categoryIcons = {
                    pemerintahan: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" x2="21" y1="22" y2="22"/><line x1="6" x2="6" y1="18" y2="11"/><line x1="10" x2="10" y1="18" y2="11"/><line x1="14" x2="14" y1="18" y2="11"/><line x1="18" x2="18" y1="18" y2="11"/><polygon points="12 2 20 7 4 7"/></svg>',
                    pendidikan: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>',
                    kesehatan: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/></svg>',
                    ibadah: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 8 7v14h8V7l-4-5z"/><path d="M4 21V11l4-2"/><path d="M20 21V11l-4-2"/></svg>',
                    ekonomi: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M2 7h20"/></svg>',
                    kawasan: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>'
                };

                const buildPoiPopup = (poi) => {
                    const color = categoryColors[poi.category] || '#185480';
                    const wrap = document.createElement('div');
                    wrap.style.minWidth = '200px';
                    wrap.style.maxWidth = '240px';
                    wrap.style.fontSize = '12px';
                    wrap.style.lineHeight = '1.45';

                    const badge = document.createElement('span');
                    badge.textContent = String(poi.category_label || 'Lokasi');
                    badge.style.display = 'inline-block';
                    badge.style.padding = '2px 8px';
                    badge.style.borderRadius = '4px';
                    badge.style.fontSize = '10px';
                    badge.style.fontWeight = '700';
                    badge.style.textTransform = 'uppercase';
                    badge.style.color = '#ffffff';
                    badge.style.backgroundColor = color;
                    wrap.appendChild(badge);

                    const title = document.createElement('div');
                    title.textContent = String(poi.name || '');
                    title.style.marginTop = '6px';
                    title.style.fontWeight = '700';
                    title.style.fontSize = '13px';
                    title.style.color = '#081D2E';
                    wrap.appendChild(title);

                    if (poi.address) {
                        const addr = document.createElement('p');
                        addr.textContent = String(poi.address);
                        addr.style.margin = '3px 0 0';
                        addr.style.color = '#4A6073';
                        wrap.appendChild(addr);
                    }

                    if (poi.description) {
                        const desc = document.createElement('p');
                        desc.textContent = String(poi.description);
                        desc.style.margin = '4px 0 0';
                        desc.style.color = '#081D2E';
                        wrap.appendChild(desc);
                    }

                    const link = document.createElement('a');
                    link.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(poi.lat + ',' + poi.lng);
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = 'Buka Rute Google Maps ->';
                    link.style.display = 'inline-block';
                    link.style.marginTop = '8px';
                    link.style.fontWeight = '600';
                    link.style.color = '#185480';
                    link.style.textDecoration = 'none';
                    wrap.appendChild(link);

                    return wrap;
                };

                const poiLayerGroup = L.layerGroup().addTo(map);
                const markersById = {};
                const pois = Array.isArray(config.pois) ? config.pois : [];

                if (pois.length > 0) {
                    pois.forEach((poi) => {
                        const color = categoryColors[poi.category] || '#185480';
                        const svg = categoryIcons[poi.category] || categoryIcons.kawasan;
                        const labelHtml = poi.is_primary
                            ? '<span class="poi-pin-label">Kantor Desa</span>'
                            : '';

                        const icon = L.divIcon({
                            className: 'poi-pin-wrap',
                            html: '<div class="poi-pin-badge"><div class="poi-pin-circle" style="background:' + color + '">' + svg + '</div>' + labelHtml + '</div>',
                            iconSize: [0, 0],
                            iconAnchor: [0, 0],
                            popupAnchor: [0, -18]
                        });

                        const m = L.marker([poi.lat, poi.lng], {
                            icon,
                            title: String(poi.name || 'Titik Lokasi'),
                            alt: String(poi.name || 'Titik Lokasi'),
                            zIndexOffset: poi.is_primary ? 500 : 100
                        });
                        m.bindPopup(buildPoiPopup(poi));
                        m._poiData = poi;
                        markersById[poi.id] = m;
                        poiLayerGroup.addLayer(m);
                    });
                } else {
                    const fallbackTitle = String(config.popupTitle || 'Kantor Desa');
                    const fallbackMarker = L.marker([config.lat, config.lng], {
                        title: fallbackTitle,
                        alt: fallbackTitle,
                    }).addTo(map);
                    const fallbackPopup = document.createElement('strong');
                    fallbackPopup.textContent = fallbackTitle;
                    fallbackMarker.bindPopup(fallbackPopup);
                }

                // Filter Search & Category Logic
                const searchInput = document.querySelector(`[data-poi-search="${config.id}"]`);
                const categorySelect = document.querySelector(`[data-poi-category="${config.id}"]`);
                const statusEl = document.querySelector(`[data-poi-status="${config.id}"]`);
                const resetBtn = document.querySelector(`[data-poi-reset="${config.id}"]`);
                const cards = Array.from(document.querySelectorAll(`[data-poi-card="${config.id}"]`));

                const applyFilter = (shouldFlyIfSingle = false) => {
                    const q = (searchInput?.value || '').trim().toLowerCase();
                    const cat = categorySelect?.value || 'all';
                    let visibleCount = 0;
                    let firstVisible = null;

                    Object.values(markersById).forEach((m) => {
                        const p = m._poiData;
                        const matchesCat = cat === 'all' || p.category === cat;
                        const matchesText = !q
                            || String(p.name || '').toLowerCase().includes(q)
                            || String(p.address || '').toLowerCase().includes(q)
                            || String(p.category_label || '').toLowerCase().includes(q);

                        const show = matchesCat && matchesText;
                        if (show) {
                            if (!poiLayerGroup.hasLayer(m)) poiLayerGroup.addLayer(m);
                            visibleCount++;
                            if (!firstVisible) firstVisible = m;
                        } else if (poiLayerGroup.hasLayer(m)) {
                            poiLayerGroup.removeLayer(m);
                        }

                        const card = cards.find((c) => c.dataset.poiId === p.id);
                        if (card) {
                            card.style.display = show ? 'flex' : 'none';
                        }
                    });

                    if (statusEl) {
                        statusEl.textContent = visibleCount === pois.length
                            ? `Menampilkan ${pois.length} titik lokasi penting di wilayah Desa Satriamekar`
                            : `Menampilkan ${visibleCount} dari ${pois.length} titik lokasi sesuai filter`;
                    }
                    if (resetBtn) {
                        resetBtn.classList.toggle('hidden', q === '' && cat === 'all');
                    }
                    if (shouldFlyIfSingle && firstVisible && visibleCount > 0 && (q !== '' || cat !== 'all')) {
                        map.flyTo(firstVisible.getLatLng(), 16, { duration: 0.5 });
                        if (visibleCount === 1) {
                            firstVisible.openPopup();
                        }
                    }
                };

                searchInput?.addEventListener('input', () => applyFilter(false));
                searchInput?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        applyFilter(true);
                    }
                });
                categorySelect?.addEventListener('change', () => applyFilter(true));
                resetBtn?.addEventListener('click', () => {
                    if (searchInput) searchInput.value = '';
                    if (categorySelect) categorySelect.value = 'all';
                    applyFilter(false);
                    if (boundaryLayer && boundaryLayer.getBounds().isValid()) {
                        map.fitBounds(boundaryLayer.getBounds(), { padding: [26, 26], maxZoom: 15 });
                    }
                });

                cards.forEach((card) => {
                    card.addEventListener('click', () => {
                        const targetMarker = markersById[card.dataset.poiId];
                        if (!targetMarker) return;
                        container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        map.flyTo(targetMarker.getLatLng(), 16, { duration: 0.55 });
                        window.setTimeout(() => targetMarker.openPopup(), 250);
                    });
                });

                // Basemap toggle buttons
                const basemapBtns = Array.from(document.querySelectorAll(`[data-basemap-btn="${config.id}"]`));
                basemapBtns.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const mode = btn.dataset.basemap;
                        if (mode === currentBasemap) return;
                        currentBasemap = mode;
                        if (mode === 'satellite') {
                            map.removeLayer(osmLayer);
                            satelliteLayer.addTo(map);
                        } else {
                            map.removeLayer(satelliteLayer);
                            osmLayer.addTo(map);
                        }
                        updateBoundaryStyle();
                        basemapBtns.forEach((b) => {
                            const active = b.dataset.basemap === currentBasemap;
                            b.classList.toggle('bg-brand-forest', active);
                            b.classList.toggle('text-white', active);
                            b.classList.toggle('font-semibold', active);
                            b.classList.toggle('text-ink-muted', !active);
                            b.classList.toggle('font-medium', !active);
                        });
                    });
                });

                // Fit boundary reset button
                document.querySelector(`[data-fit-boundary="${config.id}"]`)?.addEventListener('click', () => {
                    if (boundaryLayer && boundaryLayer.getBounds().isValid()) {
                        map.fitBounds(boundaryLayer.getBounds(), { padding: [26, 26], maxZoom: 15 });
                    } else {
                        map.setView([config.lat, config.lng], 15);
                    }
                });

                // Boundary visibility checkbox
                const toggle = document.querySelector(`[data-boundary-toggle="${config.id}"]`);
                if (toggle && boundaryLayer) {
                    toggle.addEventListener('change', () => {
                        if (toggle.checked) {
                            boundaryLayer.addTo(map);
                        } else {
                            map.removeLayer(boundaryLayer);
                        }
                    });
                }
            };

            window.initVillageBoundaryMap = function (config) {
                const container = document.getElementById(config.id);
                if (!container || container.dataset.mapLazyBound === '1') return;
                container.dataset.mapLazyBound = '1';

                let triggered = false;
                const bootMap = () => {
                    if (triggered) return;
                    triggered = true;
                    window.__loadLeafletAssets()
                        .then(() => {
                            window.requestAnimationFrame(() => window.mountVillageBoundaryMap(config));
                        })
                        .catch(() => {
                            const placeholder = container.querySelector(`[data-map-placeholder="${config.id}"]`);
                            if (placeholder) {
                                placeholder.textContent = 'Peta interaktif tidak dapat dimuat saat ini. Gunakan tombol Buka Rute di Google Maps.';
                            }
                        });
                };

                const root = document.querySelector(`[data-village-map-root="${config.id}"]`);
                const loadBtn = container.querySelector(`[data-map-load-btn="${config.id}"]`);

                const triggerBoot = () => {
                    if (loadBtn) {
                        loadBtn.disabled = true;
                        loadBtn.textContent = 'Memuat peta...';
                    }
                    bootMap();
                };

                if (config.deferUntilClick) {
                    loadBtn?.addEventListener('click', triggerBoot, { once: true });
                    root?.querySelectorAll('[data-poi-search], [data-poi-category], [data-basemap-btn], [data-focus-btn]')
                        .forEach((ctrl) => ctrl.addEventListener('pointerdown', triggerBoot, { once: true, passive: true }));
                    return;
                }

                root?.addEventListener('pointerdown', triggerBoot, { once: true, passive: true });
                root?.addEventListener('focusin', triggerBoot, { once: true });

                if ('IntersectionObserver' in window) {
                    const observer = new IntersectionObserver((entries) => {
                        if (entries.some((entry) => entry.isIntersecting)) {
                            observer.disconnect();
                            triggerBoot();
                        }
                    }, { rootMargin: '450px 0px' });
                    observer.observe(container);
                } else {
                    window.setTimeout(triggerBoot, 1200);
                }
            };
        </script>
    @endpush
@endonce

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.addEventListener('DOMContentLoaded', () => {
        window.initVillageBoundaryMap?.({
            id: @json($id),
            lat: {{ (float) $latitude }},
            lng: {{ (float) $longitude }},
            popupTitle: @json($popupTitle),
            geoJson: @json($boundaryGeoJson),
            fitBoundary: {{ $fitBoundary ? 'true' : 'false' }},
            deferUntilClick: {{ $deferUntilClick ? 'true' : 'false' }},
            pois: @json($pois),
        });
    });
</script>
@endpush
