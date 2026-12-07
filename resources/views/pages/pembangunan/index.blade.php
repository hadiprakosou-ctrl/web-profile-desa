@extends('layouts.public')

@section('title', 'Pembangunan & Perencanaan Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Informasi arah kebijakan RPJMDes, RKPDes, kabar kegiatan pembangunan infrastruktur, dan dokumentasi lapangan Pemerintah Desa Satria Mekar, Tambun Utara.')

@section('content')
<div class="bg-surface-alt border-b border-line pt-6 sm:pt-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Pembangunan Desa']]" />
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Keterbukaan Pembangunan Desa</p>
                <h1 class="mt-1 font-heading text-2xl sm:text-[32px] font-bold text-ink">Pembangunan &amp; Perencanaan Desa</h1>
                <p class="mt-2 max-w-[65ch] text-[15px] text-ink-muted">
                    Ringkasan arah prioritas RPJMDes, kabar kegiatan pembangunan infrastruktur lingkungan, agenda musyawarah desa, dan dokumen perencanaan publik {{ $profile?->village_name ?? 'Desa Satria Mekar' }}.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5 shrink-0">
                @if($apbdesEnabled ?? false)
                    <x-ui.button :href="route('pembangunan.anggaran')" variant="secondary" size="sm">
                        <x-ui.icon name="wallet" class="w-4 h-4" />
                        <span>APBDes &amp; Anggaran</span>
                    </x-ui.button>
                @endif
                <x-ui.button :href="route('profil.visi-misi')" variant="primary" size="sm">
                    <x-ui.icon name="target" class="w-4 h-4" />
                    <span>Visi &amp; Misi RPJMDes</span>
                </x-ui.button>
            </div>
        </div>

        <div class="my-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs font-medium text-ink-muted">Periode RPJMDes Aktif</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">
                    {{ $vision ? $vision->period_start.' s.d. '.$vision->period_end : 'Belum diatur' }}
                </p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs font-medium text-ink-muted">Misi Pembangunan</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">
                    {{ $vision?->missions?->count() ?? 0 }} Poin Prioritas
                </p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs font-medium text-ink-muted">Kabar Pembangunan</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">
                    {{ $developmentNews->count() }} Publikasi
                </p>
            </div>
            <div class="rounded-lg border border-line bg-white p-4">
                <p class="text-xs font-medium text-ink-muted">Dokumen Perencanaan</p>
                <p class="mt-1 font-heading text-lg font-bold text-ink tabular-nums">
                    {{ $planningDocuments->count() }} Berkas
                </p>
            </div>
        </div>

        @include('pages.pembangunan._tabs')
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-12">
    @if($vision)
        <section>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Arah Kebijakan</p>
                    <h2 class="mt-1 font-heading text-xl sm:text-[24px] font-bold text-ink">Prioritas Pembangunan Desa ({{ $vision->period_start }} s.d. {{ $vision->period_end }})</h2>
                </div>
                <a href="{{ route('profil.visi-misi') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                    <span>Detail Visi &amp; Misi</span>
                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            <div class="mt-5 rounded-lg border border-line-strong border-l-4 border-l-brand-green bg-brand-paddy-soft p-5 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-forest">Visi Pembangunan</p>
                <p class="mt-2 font-heading text-base sm:text-lg font-bold text-ink">“{{ $vision->vision_text }}”</p>
            </div>

            @if($vision->missions->isNotEmpty())
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($vision->missions as $mission)
                        <div class="flex items-start gap-3.5 rounded-lg border border-line bg-white p-4">
                            <span class="font-heading text-xl font-bold leading-none text-brand-green tabular-nums">
                                {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <p class="text-sm leading-relaxed text-ink">{{ $mission->mission_text }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if(isset($featuredWorks) && $featuredWorks->isNotEmpty())
        <section>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Monitoring Pelaksanaan</p>
                    <h2 class="mt-1 font-heading text-xl sm:text-[24px] font-bold text-ink">Progres Realisasi Pembangunan</h2>
                </div>
                <a href="{{ route('pembangunan.realisasi') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                    <span>Semua Realisasi Pembangunan</span>
                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach($featuredWorks as $work)
                    <article class="flex flex-col rounded-lg border border-line bg-white p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <x-ui.badge :tone="$work->work_status->badgeTone()">{{ $work->work_status->label() }}</x-ui.badge>
                            <span class="font-semibold text-ink-muted tabular-nums">TA {{ $work->fiscal_year }}</span>
                        </div>
                        <h3 class="font-heading text-base font-bold leading-snug text-ink">
                            <a href="{{ route('pembangunan.realisasi.show', $work->slug) }}" class="hover:text-brand-forest hover:underline">{{ $work->title }}</a>
                        </h3>
                        <p class="text-xs text-ink-muted">{{ $work->administrativeUnit?->unit_name ? $work->administrativeUnit->unit_name.' • ' : '' }}{{ $work->location_note }}</p>
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs">
                                <span class="text-ink-muted">Progres Fisik</span>
                                <span class="font-bold text-ink tabular-nums">{{ $work->physical_progress_pct }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-surface-alt">
                                <div class="h-full rounded-full bg-brand-forest" style="width: {{ min(100, $work->physical_progress_pct) }}%"></div>
                            </div>
                        </div>
                        <div class="mt-auto pt-2 border-t border-line flex items-center justify-between text-xs">
                            <span class="font-semibold text-ink tabular-nums">{{ \App\Models\BudgetReport::formatCompactIdr($work->realized_amount) }}</span>
                            <a href="{{ route('pembangunan.realisasi.show', $work->slug) }}" class="font-semibold text-brand-forest hover:underline">Lihat Detail &rarr;</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Informasi Lapangan</p>
                <h2 class="mt-1 font-heading text-xl sm:text-[24px] font-bold text-ink">Kabar Pelaksanaan Pembangunan Desa</h2>
            </div>
            <a href="{{ route('informasi.berita.index', ['kategori' => 'pembangunan-desa']) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                <span>Semua Berita Pembangunan</span>
                <x-ui.icon name="arrow-right" class="w-4 h-4" />
            </a>
        </div>

        @if($developmentNews->isNotEmpty())
            <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($developmentNews as $post)
                    <x-cards.news-card :post="$post" />
                @endforeach
            </div>
        @else
            <div class="mt-5">
                <x-ui.empty-state
                    icon="newspaper"
                    title="Belum Ada Berita Kategori Pembangunan Desa"
                    description="Kabar kegiatan infrastruktur dan pembangunan lingkungan akan tampil di sini setelah dipublikasikan."
                    :action-href="route('informasi.berita.index')"
                    action-label="Lihat Semua Berita Desa"
                />
            </div>
        @endif
    </section>

    <section class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">RKPDes &amp; Regulasi</p>
                    <h2 class="mt-1 font-heading text-xl font-bold text-ink">Dokumen Perencanaan &amp; Laporan</h2>
                </div>
                <a href="{{ route('dokumen.index') }}" class="text-sm font-semibold text-brand-green hover:underline">Semua Dokumen &rarr;</a>
            </div>

            @if($planningDocuments->isNotEmpty())
                <div class="mt-4 overflow-hidden rounded-lg border border-line bg-white divide-y divide-line">
                    @foreach($planningDocuments as $doc)
                        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <span class="text-xs font-semibold text-brand-green">{{ $doc->category?->name }}</span>
                                <h3 class="mt-0.5 font-heading text-[15px] font-semibold text-ink">
                                    <a href="{{ route('dokumen.show', $doc->slug) }}" class="hover:text-brand-forest hover:underline">{{ $doc->title }}</a>
                                </h3>
                                <p class="mt-0.5 text-xs text-ink-muted tabular-nums">
                                    {{ $doc->document_number ? $doc->document_number.' • ' : '' }}Tahun {{ $doc->document_year }} &bull; {{ $doc->fileExtensionLabel() }} ({{ $doc->mediaAsset?->humanSize() }})
                                </p>
                            </div>
                            <x-ui.button :href="route('dokumen.unduh', $doc->slug)" variant="secondary" size="sm" class="w-full sm:w-auto shrink-0">
                                <x-ui.icon name="download" class="w-4 h-4" />
                                <span>Unduh</span>
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4">
                    <x-ui.empty-state icon="file-text" title="Dokumen Perencanaan Belum Tersedia" description="Dokumen RKPDes dan laporan publik akan tampil setelah diverifikasi." />
                </div>
            @endif
        </div>

        <div class="lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Partisipasi Warga</p>
                    <h2 class="mt-1 font-heading text-xl font-bold text-ink">Agenda Musyawarah &amp; Kegiatan</h2>
                </div>
                <a href="{{ route('informasi.agenda.index') }}" class="text-sm font-semibold text-brand-green hover:underline">Semua Agenda &rarr;</a>
            </div>

            @if($upcomingEvents->isNotEmpty())
                <ul class="mt-4 overflow-hidden rounded-lg border border-line bg-white divide-y divide-line">
                    @foreach($upcomingEvents as $event)
                        <li class="flex items-start gap-3.5 p-4">
                            <div class="w-12 shrink-0 overflow-hidden rounded border border-line-strong text-center">
                                <div class="bg-brand-forest py-0.5 text-[10px] font-semibold uppercase text-white">
                                    {{ $event->starts_at->translatedFormat('M') }}
                                </div>
                                <div class="bg-white py-1 font-heading text-base font-bold text-ink tabular-nums">
                                    {{ $event->starts_at->format('d') }}
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('informasi.agenda.show', $event->slug) }}" class="font-heading text-sm font-semibold text-ink hover:text-brand-forest hover:underline">
                                    {{ $event->title }}
                                </a>
                                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-muted">
                                    <span class="inline-flex items-center gap-1 tabular-nums">
                                        <x-ui.icon name="clock" class="w-3.5 h-3.5" />
                                        {{ $event->starts_at->format('H.i') }} WIB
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
                    <x-ui.empty-state icon="calendar" title="Belum Ada Agenda Terjadwal" description="Jadwal musyawarah pembangunan desa akan tampil di sini." />
                </div>
            @endif
        </div>
    </section>

    @if($galleryAlbums->isNotEmpty())
        <section>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-green">Dokumentasi Lapangan</p>
                    <h2 class="mt-1 font-heading text-xl font-bold text-ink">Galeri Kegiatan &amp; Pembangunan</h2>
                </div>
                <a href="{{ route('galeri.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                    <span>Lihat Semua Galeri</span>
                    <x-ui.icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach($galleryAlbums as $album)
                    <a href="{{ route('galeri.show', $album->slug) }}" class="group overflow-hidden rounded-lg border border-line bg-white flex flex-col">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-brand-mist">
                            @if($album->displayCoverUrl())
                                <img src="{{ $album->displayCoverUrl() }}" alt="{{ $album->title }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-brand-forest"><x-ui.icon name="image" class="w-7 h-7 opacity-60" /></div>
                            @endif
                        </div>
                        <div class="p-3.5">
                            <p class="font-heading text-sm font-bold text-ink group-hover:text-brand-forest line-clamp-2">{{ $album->title }}</p>
                            @if($album->event_date)
                                <p class="mt-1 text-xs text-ink-muted tabular-nums">{{ $album->event_date->translatedFormat('d M Y') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

