@extends('layouts.public')

@section('title', $title.' | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <x-ui.breadcrumb :items="$breadcrumbs ?? [['label' => $title]]" />

    <div class="mb-8">
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">{{ $title }}</h1>
    </div>

    <x-ui.empty-state
        icon="info"
        :title="$title.' Belum Tersedia'"
        :description="$description"
        :action-href="route('home')"
        action-label="Kembali ke Beranda"
    />
</div>
@endsection
