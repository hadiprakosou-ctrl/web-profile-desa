@extends('pages.profil.layout', [
    'pageTitle' => 'Pemerintahan & Perangkat Desa',
    'pageSubtitle' => 'Susunan kepemimpinan, perangkat desa, serta struktur organisasi tata kerja Pemerintah Desa Satria Mekar.',
])

@section('title', 'Pemerintahan & Perangkat Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
<div class="space-y-10">
    @if($headOfficial)
        <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-6">
                <div class="mx-auto sm:mx-0 h-[160px] w-[128px] shrink-0 overflow-hidden rounded-md border border-line bg-brand-mist">
                    @if($headOfficial->photoMedia?->publicUrl())
                        <img src="{{ $headOfficial->photoMedia->publicUrl() }}"
                             alt="{{ $headOfficial->photoMedia->alt_text ?: 'Foto '.$headOfficial->name }}"
                             class="h-full w-full object-cover object-top">
                    @else
                        <div class="flex h-full w-full items-center justify-center font-heading text-2xl font-bold text-brand-forest">
                            {{ $headOfficial->initials() }}
                        </div>
                    @endif
                </div>
                <div class="min-w-0 flex-1 text-center sm:text-left">
                    <x-ui.badge tone="mist">KEPALA DESA</x-ui.badge>
                    <h2 class="mt-2.5 font-heading text-xl sm:text-2xl font-bold text-ink">{{ $headOfficial->name }}</h2>
                    <p class="mt-1 text-sm font-medium text-brand-green">{{ $headOfficial->position?->position_name ?? 'Kepala Desa Satria Mekar' }}</p>
                    @if($headOfficial->term_start || $headOfficial->term_end)
                        <p class="mt-1 text-xs text-ink-muted tabular-nums">
                            Masa Jabatan: {{ $headOfficial->term_start?->format('Y') ?? 'Belum tersedia' }} s.d. {{ $headOfficial->term_end?->format('Y') ?? 'Sekarang' }}
                        </p>
                    @endif
                    @if($headOfficial->bio)
                        <p class="mt-3 text-sm leading-relaxed text-ink-muted">{{ $headOfficial->bio }}</p>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section>
        <h2 class="font-heading text-xl font-bold text-ink">Daftar Perangkat Desa</h2>
        @if($otherOfficials->isNotEmpty())
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                @foreach($otherOfficials as $official)
                    <x-cards.official-card :official="$official" />
                @endforeach
            </div>
        @elseif(!$headOfficial)
            <div class="mt-4">
                <x-ui.empty-state
                    icon="users"
                    title="Data Perangkat Desa Belum Tersedia"
                    description="Daftar resmi perangkat desa dan jabatan sedang dalam proses verifikasi oleh Pemerintah Desa."
                />
            </div>
        @endif
    </section>

    @if($positions->isNotEmpty())
        <section class="rounded-lg border border-line bg-white p-6">
            <h2 class="font-heading text-lg font-bold text-ink">Struktur Jabatan Organisasi</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-4 py-3 border-b border-line">Jabatan</th>
                            <th class="px-4 py-3 border-b border-line">Unit / Bidang</th>
                            <th class="px-4 py-3 border-b border-line">Penjabat Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($positions as $position)
                            <tr class="hover:bg-surface-alt/60">
                                <td class="px-4 py-3 font-medium text-ink {{ $position->parent_position_id ? 'pl-8 text-ink-muted' : '' }}">
                                    {{ $position->position_name }}
                                </td>
                                <td class="px-4 py-3 text-ink-muted">{{ $position->unit_name ?: 'Sekretariat / Umum' }}</td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $position->officials->pluck('name')->implode(', ') ?: 'Belum ditetapkan' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
