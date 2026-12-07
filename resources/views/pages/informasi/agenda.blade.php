@extends('layouts.public')

@section('title', 'Agenda Kegiatan Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Informasi Desa', 'url' => route('informasi.berita.index')], ['label' => 'Agenda Kegiatan']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Agenda Kegiatan Desa</h1>

        <div class="mt-5 flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('informasi.berita.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Berita Desa
            </a>
            <a href="{{ route('informasi.pengumuman.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Pengumuman
            </a>
            <a href="{{ route('informasi.agenda.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-brand-green bg-brand-mist px-4 text-sm font-semibold text-brand-forest whitespace-nowrap">
                Agenda Kegiatan
            </a>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('informasi.agenda.index') }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $statusFilter === '' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Semua Agenda</a>
        <a href="{{ route('informasi.agenda.index', ['status' => 'upcoming']) }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $statusFilter === 'upcoming' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Akan Datang</a>
        <a href="{{ route('informasi.agenda.index', ['status' => 'completed']) }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $statusFilter === 'completed' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Selesai</a>
    </div>

    @if($events->isNotEmpty())
        <div class="space-y-4">
            @foreach($events as $event)
                <article class="flex flex-col gap-4 rounded-lg border border-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4 min-w-0">
                        <div class="w-16 shrink-0 overflow-hidden rounded border border-line text-center">
                            <div class="bg-brand-green py-0.5 text-[11px] font-bold uppercase tracking-wider text-white">
                                {{ $event->starts_at->translatedFormat('M Y') }}
                            </div>
                            <div class="bg-white py-1.5 font-heading text-xl font-bold text-ink tabular-nums">
                                {{ $event->starts_at->format('d') }}
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="mb-1.5 flex flex-wrap items-center gap-2">
                                <x-ui.badge :tone="$event->event_status->badgeTone()" :icon="$event->event_status->icon()">
                                    {{ $event->event_status->label() }}
                                </x-ui.badge>
                                @if($event->organizer_name)
                                    <span class="text-xs text-ink-muted">Penyelenggara: {{ $event->organizer_name }}</span>
                                @endif
                            </div>

                            <h2 class="font-heading text-lg font-bold text-ink">
                                <a href="{{ route('informasi.agenda.show', $event->slug) }}" class="hover:text-brand-forest hover:underline">
                                    {{ $event->title }}
                                </a>
                            </h2>

                            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-ink-muted">
                                <span class="inline-flex items-center gap-1.5 tabular-nums">
                                    <x-ui.icon name="clock" class="w-3.5 h-3.5" />
                                    {{ $event->starts_at->translatedFormat('d F Y, H:i') }} WIB
                                </span>
                                @if($event->location)
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-ui.icon name="map-pin" class="w-3.5 h-3.5" />
                                        {{ $event->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <x-ui.button :href="route('informasi.agenda.show', $event->slug)" variant="secondary" size="sm">
                            Lihat Rincian
                        </x-ui.button>
                    </div>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$events" />
    @else
        <x-ui.empty-state
            icon="calendar"
            title="Belum Ada Agenda Kegiatan"
            description="Jadwal kegiatan resmi Pemerintah Desa Satria Mekar akan ditampilkan di sini."
        />
    @endif
</div>
@endsection
