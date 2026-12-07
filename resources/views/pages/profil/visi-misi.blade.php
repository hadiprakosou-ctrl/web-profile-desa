@extends('pages.profil.layout', [
    'pageTitle' => 'Visi & Misi',
    'pageSubtitle' => 'Arah kebijakan dan sasaran pembangunan Pemerintah Desa Satria Mekar berdasarkan dokumen RPJMDes resmi.',
])

@section('title', 'Visi & Misi | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
@if($vision)
    <div class="space-y-8">
        {{-- Panel Visi (#EBF4FA Soft Sky Blue + border-l-4 #185480) --}}
        <section class="rounded-lg border border-line-strong border-l-4 border-l-brand-green bg-brand-paddy-soft p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-forest">Visi Pemerintah Desa</span>
                <span class="rounded bg-white px-2.5 py-1 text-xs font-semibold text-ink border border-line-strong tabular-nums">
                    Periode {{ $vision->period_start }} s.d. {{ $vision->period_end }}
                </span>
            </div>
            <blockquote class="mt-4 font-heading text-lg sm:text-[22px] font-bold leading-relaxed text-ink">
                “{{ $vision->vision_text }}”
            </blockquote>
            @if($vision->source_note)
                <p class="mt-4 text-xs text-ink-muted">Sumber: {{ $vision->source_note }}</p>
            @endif
        </section>

        {{-- Daftar Misi 2 Kolom --}}
        <section>
            <h2 class="font-heading text-xl font-bold text-ink">Misi Pembangunan Desa</h2>
            @if($vision->missions->isNotEmpty())
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($vision->missions as $mission)
                        <div class="flex items-start gap-4 rounded-lg border border-line bg-white p-5">
                            <span class="font-heading text-2xl font-bold leading-none text-brand-green tabular-nums">
                                {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <p class="text-[15px] leading-relaxed text-ink">{{ $mission->mission_text }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4">
                    <x-ui.empty-state icon="target" title="Daftar Misi Belum Tersedia" description="Poin misi pembangunan desa belum ditambahkan untuk periode ini." />
                </div>
            @endif
        </section>

        @if($archivedVisions->isNotEmpty())
            <section class="rounded-lg border border-line bg-surface-alt p-5">
                <h3 class="font-heading text-sm font-semibold uppercase tracking-wider text-ink-muted">Arsip Visi Periode Sebelumnya</h3>
                <ul class="mt-3 space-y-2 text-sm text-ink-muted">
                    @foreach($archivedVisions as $old)
                        <li>
                            <strong class="text-ink tabular-nums">{{ $old->period_start }} s.d. {{ $old->period_end }}:</strong>
                            {{ $old->vision_text }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@else
    <x-ui.empty-state
        icon="target"
        title="Visi & Misi Belum Tersedia"
        description="Dokumen Visi dan Misi periode berjalan belum dipublikasikan oleh Pemerintah Desa."
    />
@endif
@endsection
