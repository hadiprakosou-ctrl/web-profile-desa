@extends('layouts.admin')

@section('page_title', 'Struktur Jabatan & Perangkat Desa')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    {{-- Tambah Jabatan --}}
    <div class="lg:col-span-5">
        <form action="{{ route('admin.perangkat.positions.store') }}" method="POST" class="rounded-lg border border-line bg-white p-5 space-y-4">
            @csrf
            <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Tambah Jabatan Organisasi</h2>
            <x-forms.input name="position_code" label="Kode Jabatan" required helper="Contoh: KADES, SEKDES, KAUR_TU" />
            <x-forms.input name="position_name" label="Nama Jabatan" required helper="Contoh: Kepala Desa" />
            <x-forms.input name="unit_name" label="Unit / Bidang (Opsional)" />
            <div class="grid grid-cols-2 gap-3">
                <x-forms.select name="parent_position_id" label="Atasan Langsung">
                    <option value="">-- Puncak / Tidak Ada --</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}">{{ $pos->position_name }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.input name="sort_order" label="Urutan" type="number" value="0" required />
            </div>
            <x-ui.button type="submit" variant="secondary" class="w-full">Simpan Jabatan</x-ui.button>
        </form>
    </div>

    {{-- Tambah Perangkat Desa --}}
    <div class="lg:col-span-7">
        <form action="{{ route('admin.perangkat.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-5 space-y-4">
            @csrf
            <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Tambah Perangkat Desa</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-forms.select name="position_id" label="Jabatan" required>
                    <option value="">-- Pilih Jabatan --</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}">{{ $pos->position_name }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.input name="name" label="Nama Lengkap &amp; Gelar" required />
                <x-forms.input name="term_start" label="Tanggal Mulai Jabatan" type="date" />
                <x-forms.input name="term_end" label="Tanggal Akhir Jabatan" type="date" />
                <x-forms.select name="status" label="Status Publikasi" required>
                    <option value="published">Terbit</option>
                    <option value="draft">Draft</option>
                </x-forms.select>
                <x-forms.input name="display_order" label="Urutan Tampil" type="number" value="0" required />
            </div>
            <x-forms.textarea name="bio" label="Profil Singkat (Opsional, tanpa NIK/HP pribadi)" rows="2" />
            <div>
                <label for="official_photo" class="mb-1.5 block text-sm font-medium text-ink">Foto Resmi (3:4 disarankan, maks 2 MB)</label>
                <input id="official_photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
            </div>
            <x-ui.button type="submit" variant="primary">Simpan Perangkat Desa</x-ui.button>
        </form>
    </div>
</div>

<section class="rounded-lg border border-line bg-white overflow-hidden">
    <div class="border-b border-line px-5 py-4">
        <h2 class="font-heading text-base font-bold text-ink">Daftar Perangkat Desa</h2>
    </div>
    @if($officials->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 border-b border-line">Nama</th>
                        <th class="px-5 py-3 border-b border-line">Jabatan</th>
                        <th class="px-5 py-3 border-b border-line">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($officials as $official)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-ink">{{ $official->name }}</td>
                            <td class="px-5 py-3.5 text-ink-muted">{{ $official->position?->position_name }}</td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :tone="$official->status->badgeTone()">{{ $official->status->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$officials" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="users" title="Belum Ada Data Perangkat" description="Tambahkan jabatan organisasi lalu input nama perangkat desa." /></div>
    @endif
</section>
@endsection
