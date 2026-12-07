@extends('layouts.admin')

@section('page_title', 'Wilayah Administratif & Batas Desa')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    {{-- Batas Wilayah --}}
    <form action="{{ route('admin.wilayah.boundaries.update') }}" method="POST" class="lg:col-span-5 rounded-lg border border-line bg-white p-5 space-y-4">
        @csrf
        @method('PUT')
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Batas Wilayah Desa</h2>

        @foreach(\App\Enums\BoundaryDirection::cases() as $dir)
            @php $b = $boundaries->get($dir->value); @endphp
            <div class="rounded border border-line bg-surface-alt p-3 space-y-2.5">
                <p class="text-xs font-bold uppercase tracking-wider text-brand-forest">Sebelah {{ $dir->label() }}</p>
                <input type="text" name="boundaries[{{ $dir->value }}][neighbor_name]" value="{{ old("boundaries.{$dir->value}.neighbor_name", $b?->neighbor_name) }}" placeholder="Nama desa/kelurahan berbatasan" class="w-full min-h-[40px] rounded border border-line-strong bg-white px-3 text-sm">
                <input type="text" name="boundaries[{{ $dir->value }}][neighbor_subdistrict]" value="{{ old("boundaries.{$dir->value}.neighbor_subdistrict", $b?->neighbor_subdistrict) }}" placeholder="Kecamatan (opsional)" class="w-full min-h-[40px] rounded border border-line-strong bg-white px-3 text-sm">
            </div>
        @endforeach

        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Batas Wilayah</x-ui.button>
    </form>

    {{-- Unit Wilayah Dusun/RW/RT --}}
    <div class="lg:col-span-7 space-y-6">
        <form action="{{ route('admin.wilayah.units.store') }}" method="POST" class="rounded-lg border border-line bg-white p-5 space-y-4">
            @csrf
            <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Tambah Dusun / RW / RT</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-forms.select name="unit_type" label="Tipe Unit" required>
                    @foreach(\App\Enums\AdministrativeUnitType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.select name="parent_id" label="Induk Wilayah (Untuk RW/RT)">
                    <option value="">-- Tidak Ada (Level Dusun) --</option>
                    @foreach($parentOptions as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->unit_type->label() }}: {{ $parent->unit_name }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.input name="unit_code" label="Kode Unit Unik" required helper="Contoh: DSN-01, RW-001, RT-001-01" />
                <x-forms.input name="unit_name" label="Nama Unit" required helper="Contoh: Dusun I / RW 001 / RT 001" />
                <x-forms.input name="head_name" label="Nama Ketua/Kepala (Opsional)" />
                <x-forms.input name="sort_order" label="Urutan" type="number" value="0" required />
            </div>
            <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" name="head_name_public" value="1" class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Izinkan nama kepala/ketua tampil di halaman publik (memiliki persetujuan)</span>
            </label>
            <x-ui.button type="submit" variant="secondary">Simpan Unit Wilayah</x-ui.button>
        </form>

        <div class="rounded-lg border border-line bg-white overflow-hidden">
            @if($units->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                            <tr>
                                <th class="px-4 py-3 border-b border-line">Tipe</th>
                                <th class="px-4 py-3 border-b border-line">Kode</th>
                                <th class="px-4 py-3 border-b border-line">Nama Unit</th>
                                <th class="px-4 py-3 border-b border-line">Induk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($units as $unit)
                                <tr>
                                    <td class="px-4 py-3"><x-ui.badge tone="mist">{{ $unit->unit_type->label() }}</x-ui.badge></td>
                                    <td class="px-4 py-3 font-mono text-xs text-ink-muted">{{ $unit->unit_code }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $unit->unit_name }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $unit->parent?->unit_name ?: 'Belum tersedia' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-4 pb-4"><x-ui.pagination :paginator="$units" /></div>
            @else
                <div class="p-6"><x-ui.empty-state icon="building" title="Belum Ada Unit Wilayah" description="Tambahkan Dusun, RW, dan RT menggunakan formulir di atas." /></div>
            @endif
        </div>
    </div>
</div>
@endsection
