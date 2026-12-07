@extends('pages.profil.layout', [
    'pageTitle' => 'Wilayah Administratif',
    'pageSubtitle' => 'Pembagian wilayah administratif tingkat Dusun, Rukun Warga (RW), dan Rukun Tetangga (RT) di Desa Satria Mekar.',
])

@section('title', 'Wilayah Administratif | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('profil_content')
@if($dusuns->isNotEmpty() || $flatUnits->isNotEmpty())
    <div class="space-y-6">
        @if($dusuns->isNotEmpty())
            {{-- Desktop Table --}}
            <div class="hidden sm:block overflow-hidden rounded-lg border border-line bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-5 py-3.5 border-b border-line">Kode</th>
                            <th class="px-5 py-3.5 border-b border-line">Nama Dusun</th>
                            <th class="px-5 py-3.5 border-b border-line">Kepala Dusun</th>
                            <th class="px-5 py-3.5 border-b border-line text-right">Jumlah RW</th>
                            <th class="px-5 py-3.5 border-b border-line text-right">Jumlah RT</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php $totalRw = 0; $totalRt = 0; @endphp
                        @foreach($dusuns as $dusun)
                            @php
                                $rwCount = $dusun->children->where('unit_type', \App\Enums\AdministrativeUnitType::Rw)->count();
                                $rtCount = $dusun->children->sum(fn ($rw) => $rw->children->count());
                                $totalRw += $rwCount;
                                $totalRt += $rtCount;
                            @endphp
                            <tr class="hover:bg-surface-alt/60">
                                <td class="px-5 py-3.5 font-mono text-xs text-ink-muted">{{ $dusun->unit_code }}</td>
                                <td class="px-5 py-3.5 font-semibold text-ink">{{ $dusun->unit_name }}</td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    {{ ($dusun->head_name_public && $dusun->head_name) ? $dusun->head_name : 'Tidak dipublikasikan' }}
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums text-ink">{{ $rwCount }}</td>
                                <td class="px-5 py-3.5 text-right tabular-nums text-ink">{{ $rtCount }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-brand-mist font-semibold text-brand-forest">
                        <tr>
                            <td colspan="3" class="px-5 py-3.5 border-t border-line">Total Wilayah ({{ $dusuns->count() }} Dusun)</td>
                            <td class="px-5 py-3.5 border-t border-line text-right tabular-nums">{{ $totalRw }}</td>
                            <td class="px-5 py-3.5 border-t border-line text-right tabular-nums">{{ $totalRt }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Mobile Stacked Cards (< 640px) --}}
            <div class="sm:hidden space-y-3">
                @foreach($dusuns as $dusun)
                    @php
                        $rwCount = $dusun->children->where('unit_type', \App\Enums\AdministrativeUnitType::Rw)->count();
                        $rtCount = $dusun->children->sum(fn ($rw) => $rw->children->count());
                    @endphp
                    <div class="rounded-lg border border-line bg-white p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-heading text-base font-bold text-ink">{{ $dusun->unit_name }}</span>
                            <span class="rounded bg-surface-alt px-2 py-0.5 text-xs font-mono text-ink-muted">{{ $dusun->unit_code }}</span>
                        </div>
                        <dl class="grid grid-cols-2 gap-2 border-t border-line pt-2 text-xs">
                            <div>
                                <dt class="text-ink-muted">Jumlah RW</dt>
                                <dd class="font-semibold text-ink tabular-nums">{{ $rwCount }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Jumlah RT</dt>
                                <dd class="font-semibold text-ink tabular-nums">{{ $rtCount }}</dd>
                            </div>
                            @if($dusun->head_name_public && $dusun->head_name)
                                <div class="col-span-2">
                                    <dt class="text-ink-muted">Kepala Dusun</dt>
                                    <dd class="font-medium text-ink">{{ $dusun->head_name }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@else
    <x-ui.empty-state
        icon="building"
        title="Data Wilayah Administratif Belum Tersedia"
        description="Struktur pembagian Dusun, RW, dan RT Desa Satria Mekar sedang disiapkan oleh operator desa."
    />
@endif
@endsection
