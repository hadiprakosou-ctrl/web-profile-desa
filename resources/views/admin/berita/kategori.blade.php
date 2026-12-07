@extends('layouts.admin')

@section('page_title', 'Kategori Berita Desa')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <form action="{{ route('admin.berita.kategori.store') }}" method="POST" class="lg:col-span-4 rounded-lg border border-line bg-white p-5 space-y-4 self-start">
        @csrf
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-2.5">Tambah Kategori Berita</h2>
        <x-forms.input name="name" label="Nama Kategori" required />
        <x-forms.input name="slug" label="Slug URL (Opsional)" helper="Kosongkan untuk generate otomatis" />
        <x-forms.textarea name="description" label="Deskripsi Singkat" rows="2" />
        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-line-strong text-brand-green">
            <span>Aktif</span>
        </label>
        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Kategori</x-ui.button>
    </form>

    <div class="lg:col-span-8 rounded-lg border border-line bg-white overflow-hidden">
        @if($categories->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-5 py-3 border-b border-line">Nama &amp; Slug</th>
                            <th class="px-5 py-3 border-b border-line text-right">Jumlah Berita</th>
                            <th class="px-5 py-3 border-b border-line text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($categories as $category)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-ink">{{ $category->name }}</p>
                                    <p class="text-xs font-mono text-ink-muted">{{ $category->slug }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums text-ink">{{ $category->posts_count }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    @if($category->posts_count === 0)
                                        <form action="{{ route('admin.berita.kategori.destroy', $category) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                        </form>
                                    @else
                                        <span class="text-xs text-ink-muted">Digunakan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-6"><x-ui.empty-state icon="file-text" title="Belum Ada Kategori" description="Tambahkan kategori berita menggunakan formulir di sebelah kiri." /></div>
        @endif
    </div>
</div>
@endsection
