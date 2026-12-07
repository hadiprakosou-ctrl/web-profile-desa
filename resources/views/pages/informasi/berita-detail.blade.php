@extends('layouts.public')

@section('title', $post->displayMetaTitle().' | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', $post->displayMetaDescription())
@section('og_type', 'article')
@section('noindex', $isPreview ? 'true' : 'false')

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    @if($isPreview)
        <x-ui.alert tone="warning" title="Mode Pratinjau Internal (Preview)" class="mb-6">
            Halaman ini merupakan pratinjau internal bagi pengelola (status saat ini: <strong>{{ $post->status->label() }}</strong>) dan belum tampil untuk masyarakat umum.
        </x-ui.alert>
    @endif

    <div class="mx-auto max-w-[760px]">
        <x-ui.breadcrumb :items="[
            ['label' => 'Informasi Desa', 'url' => route('informasi.berita.index')],
            ['label' => 'Berita Desa', 'url' => route('informasi.berita.index')],
            ['label' => \Illuminate\Support\Str::limit($post->title, 50)],
        ]" />

        <article>
            <header>
                <div class="flex flex-wrap items-center gap-3 text-xs text-ink-muted">
                    @if($post->category)
                        <a href="{{ route('informasi.berita.index', ['kategori' => $post->category->slug]) }}"
                           class="rounded bg-brand-mist px-2.5 py-1 font-semibold text-brand-forest hover:underline">
                            {{ $post->category->name }}
                        </a>
                    @endif
                    <time datetime="{{ ($post->published_at ?? $post->created_at)->toIso8601String() }}" class="tabular-nums">
                        {{ ($post->published_at ?? $post->created_at)->translatedFormat('d F Y') }}
                    </time>
                    @if($post->author)
                        <span aria-hidden="true">&bull;</span>
                        <span>Oleh {{ $post->author->name }}</span>
                    @endif
                </div>

                <h1 class="mt-4 font-heading text-2xl sm:text-[32px] font-bold leading-tight text-ink">
                    {{ $post->title }}
                </h1>

                @if($post->excerpt)
                    <p class="mt-3 text-base sm:text-lg leading-relaxed text-ink-muted">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </header>

            @if($post->thumbnailMedia?->publicUrl())
                <figure class="mt-6 overflow-hidden rounded-lg border border-line bg-surface-alt">
                    <div class="aspect-[16/9] w-full overflow-hidden">
                        <img src="{{ $post->thumbnailMedia->publicUrl() }}"
                             alt="{{ $post->thumbnailMedia->alt_text ?: $post->title }}"
                             class="h-full w-full object-cover">
                    </div>
                    @if($post->thumbnailMedia->caption)
                        <figcaption class="border-t border-line px-4 py-2.5 text-xs text-ink-muted">
                            {{ $post->thumbnailMedia->caption }}
                        </figcaption>
                    @endif
                </figure>
            @endif

            <div class="mt-8 editorial-prose">
                {!! $post->body !!}
            </div>

            {{-- Share Bar --}}
            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-y border-line py-4" x-data="{ copied: false }">
                <a href="{{ route('informasi.berita.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-green hover:text-brand-forest hover:underline">
                    <x-ui.icon name="arrow-left" class="w-4 h-4" />
                    <span>Kembali ke Daftar Berita</span>
                </a>

                <button type="button"
                        @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                        class="inline-flex min-h-[40px] items-center gap-2 rounded border border-line-strong bg-white px-3.5 py-1.5 text-sm font-medium text-ink hover:bg-surface-alt">
                    <x-ui.icon name="share-2" class="w-4 h-4 text-brand-green" />
                    <span x-text="copied ? 'Tautan Tersalin' : 'Salin Tautan'">Salin Tautan</span>
                </button>
            </div>
        </article>

        @if($relatedPosts->isNotEmpty())
            <section class="mt-10">
                <h2 class="font-heading text-xl font-bold text-ink">Berita Terkait Lainnya</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    @foreach($relatedPosts as $related)
                        <x-cards.news-card :post="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
