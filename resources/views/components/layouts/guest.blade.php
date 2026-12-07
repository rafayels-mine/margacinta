@props(['title' => null])
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f4a2d">
    <title>{{ $title ? $title.' — ' : '' }}DESAMARGA</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
    @livewireStyles
</head>
<body class="min-h-full bg-brand-800">
    <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
        <img src="{{ asset('img/banner-desa.svg') }}" alt="" class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 w-full object-cover object-right opacity-30" aria-hidden="true">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-brand-900/70 via-brand-800/80 to-brand-800/95" aria-hidden="true"></div>

        <div class="relative mb-8"><x-logo :light="true" :stacked="true" /></div>
        <div class="relative w-full max-w-md">{{ $slot }}</div>
        <p class="relative mt-6 text-sm text-white/80">Sistem Keuangan dan HPP UMKM · Pangandaran</p>
    </main>
    <x-toast-container />
    <x-confirm-dialog />
    @livewireScripts
</body>
</html>
