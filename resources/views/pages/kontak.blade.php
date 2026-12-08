@extends('layouts.public')

@section('title', 'Kontak Resmi | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Kontak Desa']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Kontak Resmi Pemerintah Desa</h1>
        <p class="mt-2 max-w-[65ch] text-[15px] text-ink-muted">
            Kanal komunikasi resmi, jam operasional pelayanan kantor desa, dan lokasi Kantor {{ $profile?->official_name ?? 'Pemerintah Desa Satria Mekar' }}.
        </p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
    @if(session('success'))
        <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
    @endif

    {{-- 4 Kartu Informasi Kontak --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-line bg-white p-5">
            <div class="flex h-10 w-10 items-center justify-center rounded bg-brand-mist text-brand-forest">
                <x-ui.icon name="map-pin" class="w-5 h-5" />
            </div>
            <h2 class="mt-3.5 font-heading text-sm font-semibold uppercase tracking-wider text-ink-muted">Alamat Kantor</h2>
            <p class="mt-1.5 text-sm leading-relaxed text-ink">{{ $profile?->address ?: 'Belum dikonfirmasi' }}</p>
        </div>

        <div class="rounded-lg border border-line bg-white p-5">
            <div class="flex h-10 w-10 items-center justify-center rounded bg-brand-mist text-brand-forest">
                <x-ui.icon name="phone" class="w-5 h-5" />
            </div>
            <h2 class="mt-3.5 font-heading text-sm font-semibold uppercase tracking-wider text-ink-muted">Telepon Resmi</h2>
            <p class="mt-1.5 text-base font-semibold text-ink tabular-nums">{{ $profile?->phone ?: 'Belum tersedia' }}</p>
        </div>

        <div class="rounded-lg border border-line bg-white p-5">
            <div class="flex h-10 w-10 items-center justify-center rounded bg-brand-mist text-brand-forest">
                <x-ui.icon name="mail" class="w-5 h-5" />
            </div>
            <h2 class="mt-3.5 font-heading text-sm font-semibold uppercase tracking-wider text-ink-muted">Email Resmi</h2>
            <p class="mt-1.5 text-sm font-semibold text-ink break-all">{{ $profile?->email ?: 'Belum tersedia' }}</p>
        </div>

        <div class="rounded-lg border border-line bg-white p-5">
            <div class="flex h-10 w-10 items-center justify-center rounded bg-brand-mist text-brand-forest">
                <x-ui.icon name="message-square" class="w-5 h-5" />
            </div>
            <h2 class="mt-3.5 font-heading text-sm font-semibold uppercase tracking-wider text-ink-muted">WhatsApp Layanan</h2>
            @if($profile?->whatsapp)
                @php $waDigits = preg_replace('/[^0-9]/', '', $profile->whatsapp); @endphp
                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="mt-1.5 inline-block text-base font-semibold text-brand-green hover:underline tabular-nums">
                    {{ $profile->whatsapp }}
                </a>
            @else
                <p class="mt-1.5 text-sm text-ink-muted">Belum tersedia</p>
            @endif
        </div>
    </div>

    {{-- Bagian Utama (5+7) --}}
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="lg:col-span-5 space-y-6">
            <section class="rounded-lg border border-line bg-white p-6 space-y-4">
                <h2 class="font-heading text-lg font-bold text-ink">Jam Operasional Pelayanan</h2>
                <x-ui.office-hours-status :hours="$profile?->operational_hours_json" mode="card" />
                @if(!empty($profile?->operational_hours_json))
                    <ul class="divide-y divide-line text-sm">
                        @foreach($profile->operational_hours_json as $line)
                            <li class="py-2.5 text-ink">{{ $line }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-muted">Jam operasional belum dikonfirmasi oleh Pemerintah Desa.</p>
                @endif
            </section>

            @if(!empty($profile?->social_links_json))
                <section class="rounded-lg border border-line bg-white p-6">
                    <h2 class="font-heading text-lg font-bold text-ink">Media Sosial Resmi</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach($profile->social_links_json as $platform => $url)
                            @php
                                $socialScheme = strtolower((string) parse_url((string) $url, PHP_URL_SCHEME));
                                $safeSocialUrl = filter_var((string) $url, FILTER_VALIDATE_URL) !== false && in_array($socialScheme, ['http', 'https'], true)
                                    ? $url
                                    : null;
                            @endphp
                            @if($safeSocialUrl)
                                <li>
                                    <a href="{{ $safeSocialUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-medium text-brand-green hover:text-brand-forest hover:underline capitalize">
                                        <x-ui.icon name="external-link" class="w-4 h-4" />
                                        <span>{{ $platform }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div class="lg:col-span-7">
            <div class="overflow-hidden rounded-lg border border-line bg-white">
                @if($mapEnabled && $profile?->latitude && $profile?->longitude)
                    <x-map.village-map
                        id="contact-village-map"
                        :latitude="$profile->latitude"
                        :longitude="$profile->longitude"
                        :popup-title="$profile->official_name ?? 'Kantor Desa Satria Mekar'"
                        height-class="h-[320px] lg:h-[380px]"
                    />
                @else
                    <div class="flex h-[320px] flex-col items-center justify-center p-6 text-center bg-brand-mist/40">
                        <x-ui.icon name="map-pin" class="w-8 h-8 text-brand-forest mb-2" />
                        <p class="font-heading text-base font-bold text-ink">Peta Lokasi Kantor Desa Belum Dikonfirmasi</p>
                        <p class="mt-1 max-w-md text-sm text-ink-muted">Koordinat lokasi resmi akan muncul di sini setelah diverifikasi oleh pengelola website.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Formulir Pesan Umum (Kondisional sesuai SiteSetting module_contact_form_enabled) --}}
    @if($contactFormEnabled)
        <section class="rounded-lg border border-line bg-white p-6 sm:p-8" x-data="{ len: {{ mb_strlen((string) old('message', '')) }} }">
            <div class="max-w-[720px]">
                <h2 class="font-heading text-xl font-bold text-ink">Kirim Pesan atau Pertanyaan Umum</h2>
                <p class="mt-1 text-sm text-ink-muted">Formulir ini ditujukan untuk pertanyaan informasi umum website. Jangan mencantumkan NIK, nomor KK, atau data pribadi sensitif.</p>

                <form action="{{ route('kontak.store') }}" method="POST" class="mt-6 space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-forms.input name="sender_name" label="Nama Lengkap" required />
                        <x-forms.input name="sender_contact" label="Nomor Telepon / Email" required helper="Untuk keperluan tindak lanjut balasan resmi" />
                    </div>

                    <x-forms.input name="subject" label="Subjek Pesan" required />

                    <div>
                        <label for="field_message" class="mb-1.5 block text-sm font-medium text-ink">
                            Isi Pesan <span class="text-semantic-danger-text" aria-hidden="true">*</span>
                        </label>
                        <textarea id="field_message"
                                  name="message"
                                  rows="5"
                                  maxlength="1000"
                                  required
                                  x-on:input="len = $el.value.length"
                                  class="w-full rounded border border-line-strong bg-white px-3 py-2.5 text-base md:text-[15px] text-ink focus:border-brand-green focus:outline-none focus:ring-3 focus:ring-brand-mist">{{ old('message') }}</textarea>
                        <div class="mt-1 flex items-center justify-between text-xs text-ink-muted">
                            <span>Maksimal 1.000 karakter.</span>
                            <span class="tabular-nums" x-text="len + '/1000'">0/1000</span>
                        </div>
                        @error('message')
                            <p class="mt-1 text-[13px] text-semantic-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="privacy_consent" value="1" required {{ old('privacy_consent') ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green focus:ring-brand-green">
                        <span>Saya menyetujui <a href="{{ route('kebijakan-privasi') }}" class="text-brand-green underline">Kebijakan Privasi</a> dan memahami pesan ini tidak memuat data kependudukan pribadi (NIK/KK).</span>
                    </label>
                    @error('privacy_consent')
                        <p class="text-[13px] text-semantic-danger-text">{{ $message }}</p>
                    @enderror

                    <div>
                        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-language="id"></div>
                        @error('cf-turnstile-response')
                            <p class="mt-2 text-sm text-semantic-danger-text" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full sm:w-auto">
                        Kirim Pesan Resmi
                    </x-ui.button>
                </form>
            </div>
        </section>
    @endif
</div>
@endsection

@if($contactFormEnabled)
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif
