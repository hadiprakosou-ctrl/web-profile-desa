@extends('layouts.public')

@section('title', $event->title.' | Agenda Kegiatan Desa')

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <div class="mx-auto max-w-[760px]">
        <x-ui.breadcrumb :items="[
            ['label' => 'Informasi Desa', 'url' => route('informasi.berita.index')],
            ['label' => 'Agenda Kegiatan', 'url' => route('informasi.agenda.index')],
            ['label' => \Illuminate\Support\Str::limit($event->title, 45)],
        ]" />

        <article class="rounded-lg border border-line bg-white p-6 sm:p-8">
            <x-ui.badge :tone="$event->event_status->badgeTone()" :icon="$event->event_status->icon()">
                {{ $event->event_status->label() }}
            </x-ui.badge>

            <h1 class="mt-3 font-heading text-2xl sm:text-[30px] font-bold leading-tight text-ink">
                {{ $event->title }}
            </h1>

            <dl class="mt-5 grid grid-cols-1 gap-3 rounded-md border border-line bg-surface-alt p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase text-ink-muted">Waktu Pelaksanaan</dt>
                    <dd class="mt-1 font-medium text-ink tabular-nums">
                        {{ $event->starts_at->translatedFormat('l, d F Y • H:i') }} WIB
                        @if($event->ends_at)
                            <br><span class="text-xs text-ink-muted">s.d. {{ $event->ends_at->translatedFormat('d F Y • H:i') }} WIB</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-ink-muted">Lokasi</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $event->location ?: 'Akan diinformasikan' }}</dd>
                </div>
                @if($event->organizer_name)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase text-ink-muted">Penyelenggara</dt>
                        <dd class="mt-1 font-medium text-ink">{{ $event->organizer_name }}</dd>
                    </div>
                @endif
            </dl>

            @if($event->coverMedia?->publicUrl())
                <figure class="mt-6 overflow-hidden rounded-lg border border-line">
                    <img src="{{ $event->coverMedia->publicUrl() }}" alt="{{ $event->title }}" class="aspect-[16/9] w-full object-cover">
                </figure>
            @endif

            <div class="mt-6 editorial-prose">
                {!! $event->description !!}
            </div>

            @if($event->relatedNews && $event->relatedNews->status === \App\Enums\ContentStatus::Published)
                <div class="mt-6 rounded-md border border-line bg-brand-mist p-4">
                    <p class="text-xs font-semibold uppercase text-brand-forest">Berita Terkait</p>
                    <a href="{{ route('informasi.berita.show', $event->relatedNews->slug) }}" class="mt-1 inline-flex items-center gap-1.5 font-heading text-base font-semibold text-ink hover:text-brand-forest hover:underline">
                        <span>{{ $event->relatedNews->title }}</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            @endif

            <div class="mt-8 border-t border-line pt-5">
                <a href="{{ route('informasi.agenda.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-green hover:underline">
                    <x-ui.icon name="arrow-left" class="w-4 h-4" />
                    <span>Kembali ke Agenda Kegiatan</span>
                </a>
            </div>
        </article>
    </div>
</div>
@endsection
