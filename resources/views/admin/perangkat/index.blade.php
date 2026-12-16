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

    {{-- Tambah atau Edit Perangkat Desa --}}
    <div class="lg:col-span-7">
        @php
            $isEditing = $editingOfficial !== null;
            $formAction = $isEditing
                ? route('admin.perangkat.update', $editingOfficial)
                : route('admin.perangkat.store');
            $selectedPosition = old('position_id', $editingOfficial?->position_id);
            $selectedStatus = old('status', $editingOfficial?->status?->value ?? 'published');
        @endphp
        <form id="form-perangkat" action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="rounded-lg border {{ $isEditing ? 'border-brand-green' : 'border-line' }} bg-white p-5 space-y-4">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2.5">
                <h2 class="font-heading text-base font-bold text-ink">
                    {{ $isEditing ? 'Edit Perangkat Desa: '.$editingOfficial->name : 'Tambah Perangkat Desa' }}
                </h2>
                @if($isEditing)
                    <a href="{{ route('admin.perangkat.index') }}" class="text-xs font-semibold text-brand-forest hover:underline">
                        Batal Edit &amp; Tambah Baru
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-forms.select name="position_id" label="Jabatan" required>
                    <option value="">-- Pilih Jabatan --</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}" @selected((int) $selectedPosition === $pos->id)>{{ $pos->position_name }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.input name="name" label="Nama Lengkap &amp; Gelar" :value="$editingOfficial?->name" required />
                <x-forms.input name="term_start" label="Tanggal Mulai Jabatan" type="date" :value="$editingOfficial?->term_start?->format('Y-m-d')" />
                <x-forms.input name="term_end" label="Tanggal Akhir Jabatan" type="date" :value="$editingOfficial?->term_end?->format('Y-m-d')" />
                <x-forms.select name="status" label="Status Publikasi" required>
                    <option value="published" @selected($selectedStatus === 'published')>Terbit</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
                    <option value="archived" @selected($selectedStatus === 'archived')>Arsip</option>
                </x-forms.select>
                <x-forms.input name="display_order" label="Urutan Tampil" type="number" :value="$editingOfficial?->display_order ?? 0" required />
            </div>

            <x-forms.textarea name="bio" label="Profil Singkat (Opsional, tanpa NIK/HP pribadi)" :value="$editingOfficial?->bio" rows="2" />

            <div>
                <label for="official_photo" class="mb-1.5 block text-sm font-medium text-ink">
                    Foto Resmi (3:4 disarankan, maks 2 MB){{ $isEditing ? ' — Kosongkan bila tidak mengganti foto' : '' }}
                </label>
                @if($editingOfficial?->photoMedia?->publicUrl())
                    <div class="mb-2 flex items-center gap-3">
                        <img src="{{ $editingOfficial->photoMedia->publicUrl() }}" alt="Foto {{ $editingOfficial->name }}" class="h-14 w-11 rounded object-cover border border-line">
                        <span class="text-xs text-ink-muted">Foto saat ini tersimpan.</span>
                    </div>
                @endif
                <input id="official_photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
            </div>

            <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editingOfficial?->is_active ?? true)) class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Pejabat sedang aktif menjabat</span>
            </label>

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" variant="primary">
                    {{ $isEditing ? 'Perbarui Data Perangkat' : 'Simpan Perangkat Desa' }}
                </x-ui.button>
                @if($isEditing)
                    <x-ui.button :href="route('admin.perangkat.index')" variant="secondary">Batal</x-ui.button>
                @endif
            </div>
        </form>
    </div>
</div>

<section class="mt-6 rounded-lg border border-line bg-white overflow-hidden">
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
                        <th class="px-5 py-3 border-b border-line text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($officials as $official)
                        <tr class="{{ $editingOfficial?->id === $official->id ? 'bg-brand-mist/40' : '' }}">
                            <td class="px-5 py-3.5 font-semibold text-ink">
                                <div class="flex items-center gap-3">
                                    @if($official->photoMedia?->publicUrl())
                                        <img src="{{ $official->photoMedia->publicUrl() }}" alt="{{ $official->name }}" class="h-10 w-8 rounded object-cover border border-line shrink-0">
                                    @endif
                                    <div>
                                        <p>{{ $official->name }}</p>
                                        @if(!$official->is_active)
                                            <span class="text-[11px] font-normal text-ink-muted">(Nonaktif)</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-ink-muted">{{ $official->position?->position_name }}</td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :tone="$official->status->badgeTone()">{{ $official->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <x-ui.button :href="route('admin.perangkat.index', ['edit' => $official->id]).'#form-perangkat'" variant="neutral" size="sm">
                                    Edit
                                </x-ui.button>
                                <form action="{{ route('admin.perangkat.destroy', $official) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                </form>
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
