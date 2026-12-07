@extends('layouts.public')

@section('title', 'Peta Situs | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Daftar halaman publik Portal Resmi Pemerintah Desa Satria Mekar.')

@section('content')
<div class="mx-auto max-w-[960px] px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
    <x-ui.breadcrumb :items="[['label' => 'Peta Situs']]" />
    <h1 class="mt-3 font-heading text-2xl sm:text-[32px] font-bold text-ink">Peta Situs</h1>
    <p class="mt-2 text-sm text-ink-muted">Halaman publik dan konten resmi yang telah dipublikasikan.</p>

    <ul class="mt-6 divide-y divide-line rounded-lg border border-line bg-white px-5">
        @foreach($urls as $url)
            <li class="py-3"><a href="{{ $url['loc'] }}" class="break-words text-sm font-medium text-brand-green hover:underline">{{ $url['loc'] }}</a></li>
        @endforeach
    </ul>
</div>
@endsection
