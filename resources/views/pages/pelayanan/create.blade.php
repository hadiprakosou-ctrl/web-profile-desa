@extends('layouts.public')

@section('title', 'Ajukan '.$letterType->name.' | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar'))
@section('meta_description', 'Formulir pengajuan daring '.$letterType->name.' di '.($villageProfile?->official_name ?? 'Pemerintah Desa Satriamekar').'.')
@section('noindex', 'true')

@section('content')
@php
    $oldFields = old('fields', []);
    $initialBase = [
        'applicant_name' => (string) old('applicant_name', ''),
        'nik' => (string) old('nik', ''),
        'kk_number' => (string) old('kk_number', ''),
        'address' => (string) old('address', ''),
        'whatsapp_number' => (string) old('whatsapp_number', ''),
        'purpose' => (string) old('purpose', ''),
    ];
    $heirsSeed = is_array($oldFields['daftar_ahli_waris'] ?? null) && count($oldFields['daftar_ahli_waris']) > 0
        ? array_values($oldFields['daftar_ahli_waris'])
        : [['nama' => '', 'nik' => '', 'hubungan' => '', 'alamat' => '']];
@endphp

<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Pelayanan Masyarakat', 'url' => route('pelayanan.surat.index')],
            ['label' => 'Pengajuan Surat', 'url' => route('pelayanan.surat.index')],
            ['label' => $letterType->name],
        ]" />
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <x-ui.badge tone="mist">{{ $letterType->category }}</x-ui.badge>
            @if($letterType->is_priority)
                <x-ui.badge tone="success">Prioritas Layanan</x-ui.badge>
            @endif
            @if($letterType->requires_special_verification)
                <x-ui.badge tone="warning">Verifikasi Khusus</x-ui.badge>
            @endif
        </div>
        <h1 class="mt-2 font-heading text-2xl font-bold text-ink sm:text-[30px]">{{ $letterType->name }}</h1>
        <p class="mt-1.5 max-w-3xl text-sm text-ink-muted">{{ $letterType->description }}</p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 lg:px-8">
    @if($letterType->legal_notice)
        <div class="mb-6 rounded-lg border border-semantic-warning-border bg-semantic-warning-bg px-4 py-3 text-sm text-semantic-warning-text">
            <strong>Perhatian:</strong> {{ $letterType->legal_notice }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 rounded-lg border border-semantic-danger-border bg-semantic-danger-bg px-4 py-3 text-sm text-semantic-danger-text" role="alert">
            <p class="font-semibold">Periksa kembali data yang Anda isi:</p>
            <ul class="mt-1.5 list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('pelayanan.surat.store', $letterType->slug) }}"
          method="POST"
          enctype="multipart/form-data"
          class="grid grid-cols-1 gap-8 lg:grid-cols-12"
          x-data="{
              base: {{ \Illuminate\Support\Js::from($initialBase) }},
              heirs: {{ \Illuminate\Support\Js::from($heirsSeed) }},
              syncAutofill(targetId, sourceKey) {
                  const el = document.getElementById(targetId);
                  if (el && !el.dataset.touched) {
                      el.value = this.base[sourceKey] || '';
                  }
              }
          }">
        @csrf

        <div class="lg:col-span-8 space-y-6">
            {{-- Bagian 1: Data Dasar Pemohon --}}
            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="border-b border-line pb-3 mb-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-green">Langkah 1</span>
                    <h2 class="font-heading text-lg font-bold text-ink">Data Dasar Pemohon</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Data ini cukup diisi sekali dan otomatis membantu mengisi bagian formulir khusus di bawah. Mohon periksa kebenarannya sesuai KTP/KK.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="applicant_name" class="mb-1.5 block text-sm font-medium text-ink">Nama Lengkap (Sesuai KTP) <span class="text-semantic-danger-text">*</span></label>
                        <input id="applicant_name" name="applicant_name" type="text" required maxlength="120"
                               x-model="base.applicant_name"
                               @input="document.querySelectorAll('[data-autofill=applicant_name]').forEach(el => { if (!el.dataset.touched) el.value = base.applicant_name })"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="nik" class="mb-1.5 block text-sm font-medium text-ink">NIK (16 Digit) <span class="text-semantic-danger-text">*</span></label>
                        <input id="nik" name="nik" type="text" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required
                               x-model="base.nik"
                               @input="document.querySelectorAll('[data-autofill=nik]').forEach(el => { if (!el.dataset.touched) el.value = base.nik })"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="kk_number" class="mb-1.5 block text-sm font-medium text-ink">Nomor KK (16 Digit) <span class="text-semantic-danger-text">*</span></label>
                        <input id="kk_number" name="kk_number" type="text" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required
                               x-model="base.kk_number"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="birth_place" class="mb-1.5 block text-sm font-medium text-ink">Tempat Lahir <span class="text-semantic-danger-text">*</span></label>
                        <input id="birth_place" name="birth_place" type="text" required maxlength="80" value="{{ old('birth_place') }}"
                               placeholder="Contoh: Kabupaten Bekasi"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="birth_date" class="mb-1.5 block text-sm font-medium text-ink">Tanggal Lahir <span class="text-semantic-danger-text">*</span></label>
                        <input id="birth_date" name="birth_date" type="date" required
                               max="{{ now()->subDay()->format('Y-m-d') }}"
                               value="{{ old('birth_date') }}"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="gender" class="mb-1.5 block text-sm font-medium text-ink">Jenis Kelamin <span class="text-semantic-danger-text">*</span></label>
                        <select id="gender" name="gender" required class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                            <option value="">-- Pilih --</option>
                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                        </select>
                    </div>

                    <div>
                        <label for="whatsapp_number" class="mb-1.5 block text-sm font-medium text-ink">Nomor WhatsApp Aktif <span class="text-semantic-danger-text">*</span></label>
                        <input id="whatsapp_number" name="whatsapp_number" type="tel" required placeholder="0812xxxxxxxx" maxlength="24"
                               x-model="base.whatsapp_number"
                               @input="document.querySelectorAll('[data-autofill=whatsapp_number]').forEach(el => { if (!el.dataset.touched) el.value = base.whatsapp_number })"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="mb-1.5 block text-sm font-medium text-ink">Alamat Lengkap (RT, RW, Dusun, Desa) <span class="text-semantic-danger-text">*</span></label>
                        <input id="address" name="address" type="text" required maxlength="500"
                               x-model="base.address"
                               @input="document.querySelectorAll('[data-autofill=address]').forEach(el => { if (!el.dataset.touched) el.value = base.address })"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-ink">Email (Opsional)</label>
                        <input id="email" name="email" type="email" maxlength="150" value="{{ old('email') }}"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>

                    <div>
                        <label for="purpose" class="mb-1.5 block text-sm font-medium text-ink">Keperluan Pengajuan <span class="text-semantic-danger-text">*</span></label>
                        <input id="purpose" name="purpose" type="text" required maxlength="500"
                               x-model="base.purpose"
                               @input="document.querySelectorAll('[data-autofill=purpose]').forEach(el => { if (!el.dataset.touched) el.value = base.purpose })"
                               class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                    </div>
                </div>
            </section>

            {{-- Bagian 2: Formulir Khusus Jenis Surat --}}
            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="border-b border-line pb-3 mb-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-green">Langkah 2</span>
                    <h2 class="font-heading text-lg font-bold text-ink">Formulir Khusus: {{ $letterType->short_name }}</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Isi informasi khusus sesuai ketentuan {{ $letterType->name }}.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach($letterType->fieldDefinitions() as $field)
                        @php
                            $key = (string) ($field['key'] ?? '');
                            $type = (string) ($field['type'] ?? 'text');
                            $required = (bool) ($field['required'] ?? false);
                            $autofill = (string) ($field['autofill'] ?? '');
                            $oldVal = old("fields.{$key}");
                            if ($oldVal === null && $autofill !== '') {
                                $oldVal = old($autofill, '');
                            }
                            $fullSpan = in_array($type, ['textarea', 'repeater'], true) || str_contains($key, 'alamat') || str_contains($key, 'lokasi') || str_contains($key, 'keperluan') || str_contains($key, 'tujuan');
                        @endphp

                        @if($type === 'repeater')
                            <div class="sm:col-span-2 rounded-md border border-line bg-surface-alt p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <div>
                                        <p class="text-sm font-semibold text-ink">{{ $field['label'] }} @if($required)<span class="text-semantic-danger-text">*</span>@endif</p>
                                        <p class="text-xs text-ink-muted">Tambahkan seluruh ahli waris yang sah secara berurutan.</p>
                                    </div>
                                    <button type="button"
                                            @click="heirs.push({ nama: '', nik: '', hubungan: '', alamat: '' })"
                                            class="inline-flex min-h-[38px] items-center gap-1.5 rounded border border-brand-green bg-white px-3 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
                                        + Tambah Ahli Waris
                                    </button>
                                </div>

                                <div class="space-y-3">
                                    <template x-for="(heir, idx) in heirs" :key="idx">
                                        <div class="rounded border border-line bg-white p-3 grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                                            <div class="sm:col-span-3">
                                                <label class="block text-[11px] font-medium text-ink-muted mb-1">Nama Lengkap *</label>
                                                <input type="text" x-model="heir.nama" :name="`fields[{{ $key }}][${idx}][nama]`" required class="min-h-[38px] w-full rounded border border-line-strong px-2.5 text-xs text-ink">
                                            </div>
                                            <div class="sm:col-span-3">
                                                <label class="block text-[11px] font-medium text-ink-muted mb-1">NIK</label>
                                                <input type="text" x-model="heir.nik" :name="`fields[{{ $key }}][${idx}][nik]`" maxlength="16" class="min-h-[38px] w-full rounded border border-line-strong px-2.5 text-xs text-ink">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[11px] font-medium text-ink-muted mb-1">Hubungan *</label>
                                                <input type="text" x-model="heir.hubungan" :name="`fields[{{ $key }}][${idx}][hubungan]`" required placeholder="Anak/Istri" class="min-h-[38px] w-full rounded border border-line-strong px-2.5 text-xs text-ink">
                                            </div>
                                            <div class="sm:col-span-3">
                                                <label class="block text-[11px] font-medium text-ink-muted mb-1">Alamat</label>
                                                <input type="text" x-model="heir.alamat" :name="`fields[{{ $key }}][${idx}][alamat]`" class="min-h-[38px] w-full rounded border border-line-strong px-2.5 text-xs text-ink">
                                            </div>
                                            <div class="sm:col-span-1 flex items-end justify-end">
                                                <button type="button" x-show="heirs.length > 1" @click="heirs.splice(idx, 1)" class="min-h-[38px] rounded border border-semantic-danger-border px-2 text-xs text-semantic-danger-text hover:bg-semantic-danger-bg" aria-label="Hapus baris">Hapus</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @elseif($type === 'select')
                            <div class="{{ $fullSpan ? 'sm:col-span-2' : '' }}">
                                <label for="field_{{ $key }}" class="mb-1.5 block text-sm font-medium text-ink">
                                    {{ $field['label'] }} @if($required)<span class="text-semantic-danger-text">*</span>@endif
                                </label>
                                <select id="field_{{ $key }}" name="fields[{{ $key }}]" @if($required) required @endif
                                        class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                                    <option value="">-- Pilih --</option>
                                    @foreach(($field['options'] ?? []) as $opt)
                                        <option value="{{ $opt }}" @selected($oldVal === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif($type === 'textarea')
                            <div class="sm:col-span-2">
                                <label for="field_{{ $key }}" class="mb-1.5 block text-sm font-medium text-ink">
                                    {{ $field['label'] }} @if($required)<span class="text-semantic-danger-text">*</span>@endif
                                </label>
                                <textarea id="field_{{ $key }}" name="fields[{{ $key }}]" rows="3" @if($required) required @endif
                                          maxlength="{{ (int) ($field['max'] ?? 800) }}"
                                          class="w-full rounded border border-line-strong bg-white px-3 py-2 text-sm text-ink focus:border-brand-green focus:outline-none">{{ is_string($oldVal) ? $oldVal : '' }}</textarea>
                            </div>
                        @else
                            @php
                                $inputType = match ($type) {
                                    'number' => 'number',
                                    'date' => 'date',
                                    'datetime-local' => 'datetime-local',
                                    default => 'text',
                                };
                            @endphp
                            <div class="{{ $fullSpan ? 'sm:col-span-2' : '' }}">
                                <label for="field_{{ $key }}" class="mb-1.5 block text-sm font-medium text-ink">
                                    {{ $field['label'] }} @if($required)<span class="text-semantic-danger-text">*</span>@endif
                                </label>
                                <input id="field_{{ $key }}"
                                       name="fields[{{ $key }}]"
                                       type="{{ $inputType }}"
                                       value="{{ is_scalar($oldVal) ? $oldVal : '' }}"
                                       @if($autofill !== '') data-autofill="{{ $autofill }}" @endif
                                       @input="$el.dataset.touched = '1'"
                                       @if($required) required @endif
                                       @if($type === 'nik' || $type === 'kk') maxlength="16" pattern="[0-9]{16}" inputmode="numeric" @endif
                                       @if($type === 'number' && isset($field['min'])) min="{{ (int) $field['min'] }}" @endif
                                       @if($type === 'number' && isset($field['max'])) max="{{ (int) $field['max'] }}" @endif
                                       class="min-h-[44px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink focus:border-brand-green focus:outline-none">
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>

            {{-- Bagian 3: Unggah Persyaratan --}}
            <section class="rounded-lg border border-line bg-white p-5 sm:p-6">
                <div class="border-b border-line pb-3 mb-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-green">Langkah 3</span>
                    <h2 class="font-heading text-lg font-bold text-ink">Unggah Dokumen Persyaratan</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Format diterima: <strong>PDF, JPG, JPEG, PNG</strong> (maksimal 5 MB per berkas). Dokumen identitas disimpan di <em>private storage</em> dan tidak dapat diakses publik.
                    </p>
                </div>

                <div class="space-y-4">
                    @foreach($letterType->requirements as $req)
                        <div class="rounded-md border border-line bg-surface-alt p-4">
                            <label for="doc_{{ $req->code }}" class="block text-sm font-semibold text-ink">
                                {{ $req->label }}
                                @if($req->is_required)
                                    <span class="text-semantic-danger-text">*</span>
                                @else
                                    <span class="text-xs font-normal text-ink-muted">(Opsional)</span>
                                @endif
                            </label>
                            @if($req->description)
                                <p class="mt-0.5 text-xs text-ink-muted">{{ $req->description }}</p>
                            @endif
                            <input id="doc_{{ $req->code }}"
                                   name="documents[{{ $req->code }}]"
                                   type="file"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   @if($req->is_required) required @endif
                                   class="mt-2.5 block w-full text-xs text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-white file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-forest hover:file:bg-brand-mist">
                        </div>
                    @endforeach

                    <div>
                        <label for="applicant_note" class="mb-1.5 block text-sm font-medium text-ink">Catatan Tambahan untuk Petugas (Opsional)</label>
                        <textarea id="applicant_note" name="applicant_note" rows="2" maxlength="600"
                                  class="w-full rounded border border-line-strong bg-white px-3 py-2 text-sm text-ink focus:border-brand-green focus:outline-none">{{ old('applicant_note') }}</textarea>
                    </div>
                </div>

                <div class="mt-6 flex flex-col gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-ink-muted">Dengan mengirim, saya menyatakan data dan dokumen yang diunggah adalah benar.</p>
                    <x-ui.button type="submit" variant="primary" size="lg">
                        <span>Kirim Pengajuan Surat</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </x-ui.button>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-5">
            <div class="rounded-lg border border-line bg-white p-5 lg:sticky lg:top-[76px] space-y-4">
                <h2 class="font-heading text-base font-bold text-ink">Ringkasan Syarat {{ $letterType->short_name }}</h2>
                <ul class="space-y-2 text-xs text-ink-muted">
                    @foreach($letterType->requirements as $req)
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full {{ $req->is_required ? 'bg-brand-green' : 'bg-line-strong' }}"></span>
                            <span>
                                <strong class="text-ink">{{ $req->label }}</strong>
                                <span>({{ $req->is_required ? 'Wajib' : 'Opsional' }})</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="border-t border-line pt-4 text-xs text-ink-muted space-y-1.5">
                    <p><strong class="text-ink">Keamanan Data:</strong> NIK &amp; Nomor KK dienkripsi pada basis data, dan foto KTP/KK hanya dapat diakses petugas desa terautentikasi.</p>
                    <p><strong class="text-ink">Pengambilan:</strong> Pengambilan surat dilakukan di kantor desa setelah Anda menerima pemberitahuan persetujuan melalui WhatsApp.</p>
                </div>
            </div>
        </aside>
    </form>
</div>
@endsection
