@props(['title' => null])
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f4a2d">
    <title>{{ $title ? $title.' — ' : '' }}maorrebos</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Aset::versi('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}?v={{ \App\Support\Aset::versi('js/app.js') }}"></script>
    @livewireStyles
</head>
<body class="min-h-full bg-brand-800">
    <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
        <img src="{{ asset('img/ciwayang-body-rafting.webp') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[center_35%]" aria-hidden="true" fetchpriority="high" decoding="async">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-brand-900/80 via-brand-900/70 to-brand-900/90" aria-hidden="true"></div>

        <div class="relative mb-8"><x-logo :light="true" :stacked="true" /></div>
        <div class="relative w-full max-w-md">{{ $slot }}</div>
        <p class="relative mt-6 text-sm text-white/80">Sistem Keuangan dan HPP UMKM · Pangandaran</p>
    </main>
    <x-toast-container />
    <x-confirm-dialog />
    @livewireScripts
</body>
</html>
