@extends('layouts.admin')

@section('page_title', $complaint->ticket_code)
@section('back_url', route('admin.pengaduan.index'))
@section('back_label', 'Daftar Pengaduan')
@section('back_short_label', 'Pengaduan')

@section('header_badges')
    <x-ui.badge :tone="$complaint->status->badgeTone()" :icon="$complaint->status->icon()">
        {{ $complaint->status->label() }}
    </x-ui.badge>
    <x-ui.badge :tone="$complaint->priority->badgeTone()">
        Prioritas: {{ $complaint->priority->label() }}
    </x-ui.badge>
    @if($complaint->is_public_summary)
        <x-ui.badge tone="success">Ditampilkan Teranonim di Publik</x-ui.badge>
    @endif
@endsection

@section('header_actions')
    @if($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
           class="inline-flex min-h-[38px] items-center gap-2 rounded-md border border-brand-green bg-white px-3 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
            <x-ui.icon name="message-square" class="w-4 h-4" />
            <span class="hidden sm:inline">Hubungi Pelapor via WhatsApp</span>
            <span class="sm:hidden">WhatsApp</span>
        </a>
    @endif
@endsection

@section('content')
@php
    $adminUser = Auth::guard('admin')->user();
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 md:hidden">
        <x-ui.badge :tone="$complaint->status->badgeTone()" :icon="$complaint->status->icon()">
            {{ $complaint->status->label() }}
        </x-ui.badge>
        <x-ui.badge :tone="$complaint->priority->badgeTone()">
            Prioritas: {{ $complaint->priority->label() }}
        </x-ui.badge>
        @if($complaint->is_public_summary)
            <x-ui.badge tone="success">Ditampilkan Teranonim di Publik</x-ui.badge>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Isi Laporan & Lampiran --}}
        <div class="lg:col-span-7 space-y-6">
            <section class="rounded-lg border border-line bg-white p-5">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">
                    {{ $complaint->title }}
                </h2>

                <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs text-ink-muted">Kategori</dt>
                        <dd class="font-medium text-ink">{{ $complaint->category->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-muted">Tanggal Masuk</dt>
                        <dd class="text-ink tabular-nums">{{ $complaint->submitted_at?->translatedFormat('d F Y H:i') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-muted">Wilayah / Patokan Lokasi</dt>
                        <dd class="text-ink">
                            {{ $complaint->administrativeUnit?->unit_name ?? 'Umum' }}
                            @if($complaint->location_note)
                                &mdash; {{ $complaint->location_note }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-muted">Pelapor (Internal)</dt>
                        <dd class="text-ink">
                            <strong>{{ $complaint->reporter_name }}</strong>
                            @if($complaint->is_anonymous)
                                <span class="text-xs text-ink-muted">(Anonim di publik)</span>
                            @endif
                            <br>
                            <span class="font-mono text-xs text-ink-muted">WA: {{ $complaint->decryptedPhone() ?: $complaint->maskedPhone() }}</span>
                            @if($complaint->reporter_email)
                                <br><span class="text-xs text-ink-muted">{{ $complaint->reporter_email }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-md border border-line bg-surface-alt p-4 text-sm text-ink whitespace-pre-line">{{ $complaint->description }}</div>

                <div class="mt-4 space-y-3">
                    @if($complaint->attachmentMedia)
                        @php($attIsImage = str_starts_with(strtolower((string) $complaint->attachmentMedia->mime_type), 'image/'))
                        <div class="rounded-md border border-line bg-surface-alt p-3 space-y-2.5" x-data="{ showPreview: false }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ink">Lampiran Pelapor: {{ $complaint->attachmentMedia->original_name }}</span>
                                <div class="flex flex-wrap gap-2">
                                    @if($attIsImage)
                                        <button type="button"
                                                @click="showPreview = !showPreview"
                                                class="inline-flex min-h-[34px] items-center gap-1.5 rounded border border-brand-forest bg-white px-3 text-xs font-semibold text-brand-forest hover:bg-brand-mist">
                                            <x-ui.icon name="eye" class="w-4 h-4" />
                                            <span x-text="showPreview ? 'Tutup Pratinjau' : 'Lihat Langsung'">Lihat Langsung</span>
                                        </button>
                                    @else
                                        <x-ui.button :href="route('admin.pengaduan.dokumen.preview', [$complaint, 'lampiran'])" variant="secondary" size="sm" target="_blank" rel="noopener">
                                            <x-ui.icon name="eye" class="w-4 h-4" />
                                            <span>Lihat Langsung</span>
                                        </x-ui.button>
                                    @endif
                                    <x-ui.button :href="route('admin.pengaduan.dokumen.download', [$complaint, 'lampiran'])" variant="neutral" size="sm">
                                        <x-ui.icon name="download" class="w-4 h-4" />
                                        <span>Unduh</span>
                                    </x-ui.button>
                                </div>
                            </div>
                            @if($attIsImage)
                                <div x-show="showPreview" x-cloak class="pt-1">
                                    <a href="{{ route('admin.pengaduan.dokumen.preview', [$complaint, 'lampiran']) }}" target="_blank" rel="noopener" class="inline-block overflow-hidden rounded border border-line bg-white">
                                        <img :src="showPreview ? @js(route('admin.pengaduan.dokumen.preview', [$complaint, 'lampiran'])) : ''" alt="Lampiran pengaduan" class="max-h-64 w-auto object-contain">
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                    @if($complaint->resolutionMedia)
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button :href="route('admin.pengaduan.dokumen.preview', [$complaint, 'tindak-lanjut'])" variant="secondary" size="sm" target="_blank" rel="noopener">
                                <x-ui.icon name="eye" class="w-4 h-4" />
                                <span>Lihat Bukti Tindak Lanjut</span>
                            </x-ui.button>
                            <x-ui.button :href="route('admin.pengaduan.dokumen.download', [$complaint, 'tindak-lanjut'])" variant="neutral" size="sm">
                                <x-ui.icon name="download" class="w-4 h-4" />
                                <span>Unduh</span>
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            </section>

            <section class="rounded-lg border border-line bg-white p-5">
                <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Riwayat Tindak Lanjut</h2>
                <ol class="mt-4 space-y-3">
                    @foreach($complaint->logs as $log)
                        <li class="border-l-2 border-brand-green pl-3 text-xs">
                            <p class="font-semibold text-ink">
                                {{ $log->to_status->label() }}
                                @if($log->actor_name)
                                    <span class="font-normal text-ink-muted">oleh {{ $log->actor_name }}</span>
                                @endif
                            </p>
                            <p class="text-[11px] text-ink-muted tabular-nums">{{ $log->created_at?->translatedFormat('d M Y H:i') }} WIB</p>
                            <p class="mt-0.5 text-ink">{{ $log->public_note }}</p>
                            @if($log->internal_note)
                                <p class="mt-0.5 text-[11px] text-ink-muted italic">Catatan internal: {{ $log->internal_note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        {{-- Kolom Kanan: Panel Pemrosesan Admin --}}
        <div class="lg:col-span-5">
            @if($adminUser?->can('complaints.manage'))
                <section class="rounded-lg border border-line bg-white p-5">
                    <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Proses &amp; Tanggapan Perangkat Desa</h2>

                    <form action="{{ route('admin.pengaduan.update', $complaint) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="edit_status" class="mb-1 block text-xs font-medium text-ink">Status Pengaduan</label>
                                <select id="edit_status" name="status" class="min-h-[40px] w-full rounded border border-line-strong bg-white px-2.5 text-sm text-ink">
                                    @foreach($statuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status', $complaint->status->value) === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit_priority" class="mb-1 block text-xs font-medium text-ink">Prioritas</label>
                                <select id="edit_priority" name="priority" class="min-h-[40px] w-full rounded border border-line-strong bg-white px-2.5 text-sm text-ink">
                                    @foreach($priorities as $priority)
                                        <option value="{{ $priority->value }}" @selected(old('priority', $complaint->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="public_note" class="mb-1 block text-xs font-medium text-ink">Ringkasan Log Progres (Terlihat oleh Pelapor)</label>
                            <input id="public_note" type="text" name="public_note" value="{{ old('public_note') }}" maxlength="500"
                                   placeholder="Contoh: Tim lapangan meninjau lokasi pada pagi ini."
                                   class="min-h-[40px] w-full rounded border border-line-strong bg-white px-3 text-sm text-ink">
                        </div>

                        <div>
                            <label for="admin_response" class="mb-1 block text-xs font-medium text-ink">Tanggapan Resmi Pemerintah Desa</label>
                            <textarea id="admin_response" name="admin_response" rows="3" maxlength="2000"
                                      class="w-full rounded border border-line-strong bg-white px-3 py-2 text-sm text-ink">{{ old('admin_response', $complaint->admin_response) }}</textarea>
                        </div>

                        <div>
                            <label for="rejection_reason" class="mb-1 block text-xs font-medium text-ink">Alasan Penolakan (Wajib bila Status = Ditolak)</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="2" maxlength="800"
                                      class="w-full rounded border border-line-strong bg-white px-3 py-2 text-sm text-ink">{{ old('rejection_reason', $complaint->rejection_reason) }}</textarea>
                        </div>

                        <div>
                            <label for="internal_note" class="mb-1 block text-xs font-medium text-ink">Catatan Internal Petugas (Tidak Ditampilkan ke Publik)</label>
                            <textarea id="internal_note" name="internal_note" rows="2" maxlength="1500"
                                      class="w-full rounded border border-line-strong bg-white px-3 py-2 text-sm text-ink">{{ old('internal_note', $complaint->internal_note) }}</textarea>
                        </div>

                        <div>
                            <label for="resolution_attachment" class="mb-1 block text-xs font-medium text-ink">Unggah Foto / Berita Acara Tindak Lanjut (Opsional)</label>
                            <input id="resolution_attachment" type="file" name="resolution_attachment" accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full rounded border border-line-strong bg-white px-3 py-2 text-xs text-ink">
                        </div>

                        @if($adminUser->can('complaints.publish'))
                            <label class="flex items-start gap-2 rounded border border-line bg-surface-alt p-3 text-xs text-ink cursor-pointer">
                                <input type="checkbox" name="is_public_summary" value="1"
                                       {{ old('is_public_summary', $complaint->is_public_summary) ? 'checked' : '' }}
                                       class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
                                <span>
                                    <strong>Tampilkan sebagai Ringkasan Teranonim di Halaman Pengaduan Publik</strong>
                                    <span class="block text-[11px] text-ink-muted">Nomor HP, email, dan catatan internal tidak pernah ikut dipublikasikan.</span>
                                </span>
                            </label>
                        @endif

                        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Pembaruan Pengaduan</x-ui.button>
                    </form>
                </section>
            @else
                <div class="rounded-lg border border-line bg-white p-5 text-sm text-ink-muted">
                    Anda hanya memiliki izin baca (<code>complaints.view</code>). Hubungi Admin Desa atau Editor untuk menindaklanjuti pengaduan ini.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
