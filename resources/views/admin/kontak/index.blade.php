@extends('layouts.admin')

@section('page_title', 'Pesan Kontak Masuk')

@section('content')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.kontak.index') }}" class="rounded border px-3 py-1.5 text-sm {{ $status === '' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Semua</a>
    <a href="{{ route('admin.kontak.index', ['status' => 'unread']) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === 'unread' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Belum Dibaca</a>
    <a href="{{ route('admin.kontak.index', ['status' => 'read']) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === 'read' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Sudah Dibaca</a>
    <a href="{{ route('admin.kontak.index', ['status' => 'replied']) }}" class="rounded border px-3 py-1.5 text-sm {{ $status === 'replied' ? 'border-brand-green bg-brand-mist font-semibold text-brand-forest' : 'border-line bg-white text-ink' }}">Ditindaklanjuti</a>
</div>

<div class="rounded-lg border border-line bg-white overflow-hidden">
    @if($messages->isNotEmpty())
        <div class="divide-y divide-line">
            @foreach($messages as $msg)
                <div class="p-5 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-ink">{{ $msg->subject }}</p>
                            <p class="text-xs text-ink-muted">{{ $msg->sender_name }} ({{ $msg->sender_contact }}) &bull; {{ $msg->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <form action="{{ route('admin.kontak.status', $msg) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded border border-line-strong bg-white px-2.5 py-1 text-xs">
                                <option value="unread" @selected($msg->status === 'unread')>Belum Dibaca</option>
                                <option value="read" @selected($msg->status === 'read')>Sudah Dibaca</option>
                                <option value="replied" @selected($msg->status === 'replied')>Ditindaklanjuti</option>
                                <option value="archived" @selected($msg->status === 'archived')>Arsip</option>
                            </select>
                            <x-ui.button type="submit" variant="neutral" size="sm">Ubah</x-ui.button>
                        </form>
                    </div>
                    <p class="text-sm text-ink leading-relaxed">{{ $msg->message }}</p>
                </div>
            @endforeach
        </div>
        <div class="px-5 pb-5"><x-ui.pagination :paginator="$messages" /></div>
    @else
        <div class="p-6"><x-ui.empty-state icon="message-square" title="Belum Ada Pesan Masuk" description="Pesan umum dari halaman Kontak (jika modul diaktifkan) akan tercatat di sini." /></div>
    @endif
</div>
@endsection
