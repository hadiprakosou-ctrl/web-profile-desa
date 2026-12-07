@extends('layouts.public')

@section('title', 'Dokumen Publik | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Dokumen Publik']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Dokumen Publik &amp; Regulasi Desa</h1>
        <p class="mt-2 flex items-start gap-2 text-sm text-brand-forest">
            <x-ui.icon name="shield-check" class="w-4 h-4 shrink-0 mt-0.5" />
            <span>Seluruh dokumen pada halaman ini telah melalui verifikasi klasifikasi informasi publik dan bebas dari data pribadi warga.</span>
        </p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    {{-- Filter Bar --}}
    <form action="{{ route('dokumen.index') }}" method="GET" class="mb-8 rounded-lg border border-line bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-5">
                <label for="doc-q" class="sr-only">Cari dokumen</label>
                <input id="doc-q" type="search" name="q" value="{{ $search }}" placeholder="Cari judul atau nomor dokumen..."
                       class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
            </div>
            <div class="md:col-span-4">
                <label for="doc-cat" class="sr-only">Kategori dokumen</label>
                <select id="doc-cat" name="kategori" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="doc-year" class="sr-only">Tahun</label>
                <select id="doc-year" name="tahun" class="w-full min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm text-ink focus:border-brand-green focus:outline-none">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected($year == $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1">
                <x-ui.button type="submit" variant="primary" class="w-full">Cari</x-ui.button>
            </div>
        </div>
    </form>

    @if($documents->isNotEmpty())
        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-hidden rounded-lg border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-alt text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-5 py-3.5 border-b border-line">Dokumen</th>
                        <th class="px-5 py-3.5 border-b border-line">Kategori</th>
                        <th class="px-5 py-3.5 border-b border-line">Tahun</th>
                        <th class="px-5 py-3.5 border-b border-line">Format &amp; Ukuran</th>
                        <th class="px-5 py-3.5 border-b border-line text-right">Unduh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($documents as $doc)
                        <tr class="hover:bg-surface-alt/60">
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <x-ui.icon name="file-text" class="w-5 h-5 text-brand-forest shrink-0 mt-0.5" />
                                    <div>
                                        <a href="{{ route('dokumen.show', $doc->slug) }}" class="font-semibold text-brand-forest hover:underline">{{ $doc->title }}</a>
                                        @if($doc->document_number)
                                            <p class="text-xs font-mono text-ink-muted">{{ $doc->document_number }}</p>
                                        @endif
                                        @if($doc->description)
                                            <p class="mt-0.5 text-xs text-ink-muted line-clamp-1">{{ $doc->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge tone="neutral">{{ $doc->category?->name }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 font-medium tabular-nums text-ink">{{ $doc->document_year }}</td>
                            <td class="px-5 py-4 text-xs text-ink-muted tabular-nums whitespace-nowrap">
                                {{ $doc->fileExtensionLabel() }} &bull; {{ $doc->mediaAsset?->humanSize() }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <x-ui.button :href="route('dokumen.unduh', $doc->slug)" variant="secondary" size="sm">
                                    <x-ui.icon name="download" class="w-4 h-4" />
                                    <span>Unduh</span>
                                </x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Stacked Cards (< 768px) --}}
        <div class="md:hidden space-y-3">
            @foreach($documents as $doc)
                <article class="rounded-lg border border-line bg-white p-4 space-y-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <x-ui.badge tone="neutral">{{ $doc->category?->name }}</x-ui.badge>
                        <span class="font-semibold text-ink tabular-nums">{{ $doc->document_year }}</span>
                        <span class="text-ink-muted tabular-nums">{{ $doc->fileExtensionLabel() }} &bull; {{ $doc->mediaAsset?->humanSize() }}</span>
                    </div>
                    <div>
                        <h2 class="font-heading text-base font-bold text-ink"><a href="{{ route('dokumen.show', $doc->slug) }}" class="hover:text-brand-forest hover:underline">{{ $doc->title }}</a></h2>
                        @if($doc->document_number)
                            <p class="mt-0.5 text-xs font-mono text-ink-muted">{{ $doc->document_number }}</p>
                        @endif
                    </div>
                    <x-ui.button :href="route('dokumen.unduh', $doc->slug)" variant="secondary" size="sm" class="w-full">
                        <x-ui.icon name="download" class="w-4 h-4" />
                        <span>Unduh Dokumen</span>
                    </x-ui.button>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$documents" />
    @else
        <x-ui.empty-state
            icon="file-text"
            title="Belum Ada Dokumen Publik"
            description="{{ $search !== '' || $categorySlug !== '' || $year !== '' ? 'Tidak ditemukan dokumen yang cocok dengan kriteria filter.' : 'Dokumen resmi terklasifikasi publik belum dipublikasikan.' }}"
            :action-href="($search !== '' || $categorySlug !== '' || $year !== '') ? route('dokumen.index') : null"
            :action-label="($search !== '' || $categorySlug !== '' || $year !== '') ? 'Reset Filter' : null"
        />
    @endif
</div>
@endsection
