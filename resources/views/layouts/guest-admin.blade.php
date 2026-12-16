<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ $villageProfile?->logoMedia?->publicUrl() ?: asset('images/real/logo-kabupaten-bekasi.webp') }}">
    <title>@yield('title', 'Masuk Admin') | Pemerintah Desa Satriamekar</title>

    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col justify-center bg-surface-alt text-ink px-4 py-10 antialiased">
    <main class="mx-auto w-full max-w-[420px]">
        @yield('content')
    </main>
</body>
</html>
