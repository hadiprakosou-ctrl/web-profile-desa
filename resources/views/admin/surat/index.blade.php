@extends('layouts.admin')

@section('page_title', 'Antrean Pengajuan Surat Warga')

@section('content')
@php
    $queueTabs = [
        ['key' => '', 'label' => 'Semua', 'count' => $bucketCounts['all'] ?? 0],
        ['key' => 'perlu_diperiksa', 'label' => 'Perlu Diperiksa', 'count' => $bucketCounts['perlu_diperiksa'] ?? 0],
        ['key' => 'perlu_perbaikan', 'label' => 'Perlu Perbaikan', 'count' => $bucketCounts['perlu_perbaikan'] ?? 0],
        ['key' => 'siap_diambil', 'label' => 'Siap Diambil', 'count' => $bucketCounts['siap_diambil'] ?? 0],
        ['key' => 'selesai', 'label' => 'Selesai', 'count' => $bucketCounts['selesai'] ?? 0],
        ['key' => 'ditolak', 'label' => 'Ditolak', 'count' => $bucketCounts['ditolak'] ?? 0],
    ];
@endphp
<div class="space-y-5">
    {{-- Filter Sederhana Antrean (Prioritas: Perlu Diperiksa -> Selesai) --}}
    <div class="rounded-lg border border-line bg-white p-4 space-y-4">
        <div class="flex flex-wrap items-center gap-2 border-b border-line pb-3" role="tablist" aria-label="Filter status antrean surat">
            @foreach($queueTabs as $tab)
                @php
                    $isActive = $status === $tab['key'];
                    $tabUrl = route('admin.surat.index', array_filter([
                        'status' => $tab['key'] !== '' ? $tab['key'] : null,
                        'jenis' => $typeId !== '' ? $typeId : null,
                        'q' => $search !== '' ? $search : null,
                    ], fn ($v) => $v !== null));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex min-h-[36px] items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-semibold transition-colors {{ $isActive ? 'border-brand-forest bg-brand-forest text-white' : 'border-line bg-surface-alt text-ink hover:bg-brand-mist/60' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-ink-muted' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.surat.index') }}" method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            @if($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="md:col-span-6">
                <label for="surat-q" class="sr-only">Cari pengajuan</label>
                <input id="surat-q" type="search" name="q" value="{{ $search }}" placeholder="Cari nama pemohon, no. registrasi, atau no. surat resmi..."
                       class="min-h-[42px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <label for="surat-jenis" class="sr-only">Jenis surat</label>
                <select id="surat-jenis" name="jenis" class="min-h-[42px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink">
                    <option value="">Semua Jenis Surat</option>
                    @foreach($letterTypes as $type)
                        <option value="{{ $type->id }}" @selected($typeId === (string) $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <x-ui.button type="submit" variant="primary" class="w-full">Cari</x-ui.button>
            </div>
        </form>
    </div>

    {{-- Tabel Antrean (Terurut Otomatis: Perlu Diperiksa Paling Atas) --}}
    <div class="overflow-hidden rounded-lg border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface-alt text-left text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">Pemohon</th>
                        <th class="px-4 py-3">Jenis Surat</th>
                        <th class="px-4 py-3">Tanggal Masuk</th>
                        <th class="px-4 py-3">Status &amp; Nomor Surat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($applications as $app)
                        @php
                            $actionLabel = match ($app->status) {
                                \App\Enums\LetterApplicationStatus::Submitted,
                                \App\Enums\LetterApplicationStatus::UnderReview,
                                \App\Enums\LetterApplicationStatus::RevisionRequested => 'Periksa & Proses',
                                \App\Enums\LetterApplicationStatus::Approved,
                                \App\Enums\LetterApplicationStatus::ReadyForPickup => 'Kirim Kabar & Cetak',
                                default => 'Lihat Detail',
                            };
                        @endphp
                        <tr class="hover:bg-surface-alt/60">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink">{{ $app->applicant_name }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-ink-muted tabular-nums">
                                    {{ $app->registration_number }} &middot; WA {{ $app->whatsapp_number }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-ink">{{ $app->letterType?->short_name }}</span>
                                @if($app->letterType?->requires_special_verification)
                                    <span class="ml-1 inline-block rounded bg-semantic-warning-bg px-1.5 py-0.5 text-[10px] font-semibold text-semantic-warning-text">Verifikasi Khusus</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-ink tabular-nums">
                                {{ $app->submitted_at?->translatedFormat('d M Y, H:i') }}
                                @if($app->submitted_at)
                                    <span class="block text-[11px] text-ink-muted">{{ $app->submitted_at->diffForHumans() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="$app->status->badgeTone()" :icon="$app->status->icon()">
                                    {{ $app->status->label() }}
                                </x-ui.badge>
                                @if($app->official_letter_number)
                                    <span class="mt-1 block font-mono text-[11px] text-ink-muted">{{ $app->official_letter_number }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-ui.button :href="route('admin.surat.show', $app)" :variant="$app->status->isFinishedForDelivery() || $app->status === \App\Enums\LetterApplicationStatus::Rejected ? 'secondary' : 'primary'" size="sm">
                                    {{ $actionLabel }}
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">
                                Tidak ada pengajuan surat pada kategori ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applications->hasPages())
            <div class="border-t border-line px-4 py-3">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
