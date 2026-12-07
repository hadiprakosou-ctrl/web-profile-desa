@extends('pages.profil.layout', [
    'pageTitle' => 'Sejarah Desa',
    'pageSubtitle' => 'Catatan sejarah berdirinya Desa Satria Mekar beserta tonggak perjalanan pemerintahan desa.',
])

@section('title', 'Sejarah Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
@if($history)
    <div class="space-y-10">
        @if($history->coverMedia?->publicUrl())
            <figure class="overflow-hidden rounded-lg border border-line bg-surface-alt">
                <div class="aspect-[16/9] w-full overflow-hidden">
                    <img src="{{ $history->coverMedia->publicUrl() }}"
                         alt="{{ $history->coverMedia->alt_text ?: $history->title }}"
                         class="h-full w-full object-cover">
                </div>
                @if($history->coverMedia->caption)
                    <figcaption class="border-t border-line px-4 py-2.5 text-xs text-ink-muted">
                        {{ $history->coverMedia->caption }}
                    </figcaption>
                @endif
            </figure>
        @endif

        <article class="rounded-lg border border-line bg-white p-6 sm:p-8">
            <h2 class="font-heading text-xl sm:text-2xl font-bold text-ink">{{ $history->title }}</h2>

            <div class="mt-5 max-w-[68ch] editorial-prose">
                {!! $history->content !!}
            </div>

            @if($history->source_note)
                <p class="mt-6 border-t border-line pt-4 text-xs text-ink-muted">
                    <strong>Sumber Referensi:</strong> {{ $history->source_note }}
                </p>
            @endif
        </article>

        @if($history->milestones->isNotEmpty())
            <section class="rounded-lg border border-line bg-white p-6 sm:p-8">
                <h2 class="font-heading text-xl font-bold text-ink">Tonggak Perjalanan Sejarah</h2>
                <ol class="mt-6 relative border-l border-line-strong ml-3 space-y-7">
                    @foreach($history->milestones as $milestone)
                        <li class="pl-6 relative">
                            <span class="absolute -left-[7px] top-1.5 h-3.5 w-3.5 rounded-full border-2 {{ $loop->last ? 'border-brand-paddy bg-brand-green' : 'border-white bg-brand-green' }}" aria-hidden="true"></span>
                            <span class="inline-block rounded bg-brand-mist px-2 py-0.5 text-xs font-bold text-brand-forest tabular-nums">
                                {{ $milestone->year_label }}
                            </span>
                            <h3 class="mt-1.5 font-heading text-base font-semibold text-ink">{{ $milestone->event_title }}</h3>
                            @if($milestone->description)
                                <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ $milestone->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
@else
    <x-ui.empty-state
        icon="book-open"
        title="Narasi Sejarah Desa Belum Tersedia"
        description="Dokumen sejarah dan kronologi perkembangan Desa Satria Mekar belum dipublikasikan."
    />
@endif
@endsection
