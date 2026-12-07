@extends('layouts.public')

@section('title', $guide->title.' | Panduan Layanan | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', $guide->summary)

@section('content')
<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Panduan Layanan Surat', 'url' => route('layanan.index')],
            ['label' => $guide->title],
        ]" />
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge tone="mist">{{ $guide->category->label() }}</x-ui.badge>
            <x-ui.badge tone="success" icon="shield-check">{{ $guide->fee_note }}</x-ui.badge>
        </div>
        <h1 class="mt-3 font-heading text-2xl font-bold text-ink sm:text-[32px]">{{ $guide->title }}</h1>
        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-ink-muted">{{ $guide->summary }}</p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="space-y-8 lg:col-span-8">
            <section class="rounded-lg border border-line bg-white p-6">
                <div class="mb-4 flex items-center gap-2.5 border-b border-line pb-3">
                    <x-ui.icon name="check-circle" class="h-5 w-5 text-brand-forest" />
                    <h2 class="font-heading text-lg font-bold text-ink">Persyaratan Berkas yang Harus Dibawa</h2>
                </div>
                @if(!empty($guide->requirements_json))
                    <ol class="space-y-3">
                        @foreach($guide->requirements_json as $idx => $req)
                            <li class="flex items-start gap-3 text-sm leading-relaxed text-ink">
                                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-mist text-xs font-bold text-brand-forest tabular-nums">
                                    {{ $idx + 1 }}
                                </span>
                                <span class="pt-0.5">{{ $req }}</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-sm text-ink-muted">Informasi persyaratan rinci belum tersedia. Silakan hubungi petugas loket balai desa.</p>
                @endif
            </section>

            <section class="rounded-lg border border-line bg-white p-6">
                <div class="mb-4 flex items-center gap-2.5 border-b border-line pb-3">
                    <x-ui.icon name="book-open" class="h-5 w-5 text-brand-forest" />
                    <h2 class="font-heading text-lg font-bold text-ink">Alur Pengurusan di Balai Desa</h2>
                </div>
                @if(!empty($guide->steps_json))
                    <ol class="space-y-4">
                        @foreach($guide->steps_json as $idx => $step)
                            <li class="flex items-start gap-3.5 text-sm leading-relaxed text-ink">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded bg-brand-forest text-xs font-bold text-white tabular-nums">
                                    {{ $idx + 1 }}
                                </span>
                                <div class="pt-0.5">
                                    <p class="font-medium text-ink">{{ $step }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-sm text-ink-muted">Informasi alur pelayanan belum tersedia.</p>
                @endif
            </section>

            <x-ui.alert tone="info" title="Catatan Perlindungan Data Pribadi">
                Portal ini hanya menyajikan panduan prosedur dan persyaratan. Pengajuan serta verifikasi berkas kependudukan asli dilakukan langsung di loket pelayanan Balai Desa atau melalui aplikasi kependudukan resmi sesuai ketentuan berlaku.
            </x-ui.alert>
        </div>

        <aside class="space-y-6 lg:col-span-4">
            <div class="rounded-lg border border-line bg-white p-5 space-y-4">
                <h2 class="font-heading text-base font-bold text-ink">Ringkasan Layanan</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3 border-b border-line pb-2.5">
                        <dt class="text-ink-muted">Estimasi Selesai</dt>
                        <dd class="text-right font-semibold text-ink">{{ $guide->estimated_duration }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line pb-2.5">
                        <dt class="text-ink-muted">Biaya Resmi</dt>
                        <dd class="text-right font-semibold text-semantic-success-text">{{ $guide->fee_note }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-muted">Jam Pelayanan</dt>
                        <dd class="text-right font-medium text-ink">
                            {{ $guide->service_hours ?: ($profile?->service_hours ?: 'Senin–Jumat, 08.00–15.00 WIB') }}
                        </dd>
                    </div>
                </dl>

                @if($guide->formDocument)
                    <div class="border-t border-line pt-4">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">Formulir / Blangko Pendukung</p>
                        <a href="{{ route('dokumen.unduh', $guide->formDocument->slug) }}"
                           class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-green">
                            <x-ui.icon name="download" class="h-4 w-4" />
                            <span>Unduh Formulir ({{ $guide->formDocument->title }})</span>
                        </a>
                    </div>
                @endif

                <div class="border-t border-line pt-4 flex flex-col gap-2">
                    <a href="{{ route('kontak') }}" class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded border border-line-strong px-4 text-sm font-semibold text-brand-forest hover:bg-surface-alt">
                        <x-ui.icon name="map-pin" class="h-4 w-4" />
                        <span>Lokasi Balai Desa &amp; Kontak</span>
                    </a>
                    <a href="{{ route('layanan.index') }}" class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded text-sm font-medium text-ink-muted hover:text-ink">
                        <x-ui.icon name="arrow-left" class="h-4 w-4" />
                        <span>Kembali ke Daftar Layanan</span>
                    </a>
                </div>
            </div>

            @if($otherGuides->isNotEmpty())
                <div class="rounded-lg border border-line bg-white p-5">
                    <h2 class="font-heading text-base font-bold text-ink">Panduan Layanan Lainnya</h2>
                    <ul class="mt-3 divide-y divide-line">
                        @foreach($otherGuides as $other)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="{{ route('layanan.show', $other->slug) }}" class="block text-sm font-semibold text-brand-forest hover:underline">
                                    {{ $other->title }}
                                </a>
                                <p class="mt-0.5 text-xs text-ink-muted">{{ $other->estimated_duration }} &bull; {{ $other->fee_note }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
