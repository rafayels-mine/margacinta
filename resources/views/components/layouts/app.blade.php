@props(['title' => null, 'subtitle' => null])
@php
    $user = auth()->user();
    $notif = app(\App\Services\DashboardService::class)->notifikasi($user);
@endphp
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
<body class="h-full" x-data="{ sidebar: false }" x-on:keydown.escape.window="sidebar = false">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-[80] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    <x-sidebar />

    <div class="flex min-h-full flex-col lg:pl-[17rem]">
        {{-- Topbar --}}
        <header class="flex items-center gap-3 px-4 pb-2 pt-4 sm:px-6 lg:px-8 lg:pt-6">
            <button type="button" class="btn btn-neutral btn-icon lg:hidden" x-on:click="sidebar = true" aria-label="Buka menu" aria-controls="sidebar"><x-icon name="menu" class="h-6 w-6" /></button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-2xl sm:text-3xl">{{ $title ?? 'maorrebos' }}</h1>
                @if ($subtitle)<p class="truncate text-sm text-slate-600 sm:text-base">{{ $subtitle }}</p>@endif
            </div>

            @if ($user->isPemilik())
                {{-- Notifikasi --}}
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" class="relative grid h-12 w-12 place-items-center rounded-full bg-white shadow-card hover:bg-brand-50" x-on:click="open = ! open"
                            aria-haspopup="true" x-bind:aria-expanded="open" aria-label="Notifikasi{{ count($notif) ? ', '.count($notif).' baru' : '' }}">
                        <x-icon name="bell" class="h-6 w-6 text-slate-700" />
                        @if (count($notif))<span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-red-600 px-1 text-xs font-bold text-white">{{ count($notif) }}</span>@endif
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="menu-panel right-0 w-80 max-w-[85vw]">
                        <p class="px-3 pb-1 pt-2 text-sm font-semibold text-slate-900">Notifikasi</p>
                        @forelse ($notif as $n)
                            <div class="flex items-start gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-700">
                                <x-icon :name="$n['tingkat'] === 'peringatan' ? 'alert' : 'info'" class="mt-0.5 h-5 w-5 shrink-0 {{ $n['tingkat'] === 'peringatan' ? 'text-amber-600' : 'text-brand-600' }}" />
                                <span>{{ $n['pesan'] }}</span>
                            </div>
                        @empty
                            <p class="px-3 py-4 text-sm text-slate-600">Tidak ada notifikasi baru.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Akun --}}
            <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                <button type="button" class="flex min-h-[3rem] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3 shadow-card hover:bg-brand-50" x-on:click="open = ! open" aria-haspopup="true" x-bind:aria-expanded="open" aria-label="Menu akun">
                    <span class="grid h-10 w-10 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                    <span class="hidden max-w-[9rem] truncate text-sm font-semibold text-slate-900 sm:block">{{ $user->name }}</span>
                    <x-icon name="chevron-down" class="h-4 w-4 text-slate-500" />
                </button>
                <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="menu-panel right-0 w-56">
                    <div class="px-3 py-2"><p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p><p class="text-xs text-slate-600">{{ $user->role->label() }}</p></div>
                    @include('components.partials.logout-form', ['kelas' => 'menu-item'])
                </div>
            </div>
        </header>

        {{-- Banner offline (NFR-07) --}}
        <div x-data x-show="!$store.network.online" x-cloak role="status" class="mx-4 mt-2 flex items-center gap-2 rounded-xl bg-amber-100 px-4 py-2 text-sm font-medium text-amber-900 sm:mx-6 lg:mx-8">
            <x-icon name="wifi-off" class="h-4 w-4 shrink-0" />
            Anda sedang offline. Perubahan belum tersimpan; periksa sambungan internet sebelum menyimpan.
        </div>

        <main id="konten" class="w-full flex-1 px-4 pb-8 pt-3 sm:px-6 lg:px-8" tabindex="-1">
            @if ($errors->any() && ! $errors->hasAny(['email', 'password']))
                <x-alert type="danger" title="Data belum dapat disimpan" class="mb-6">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </x-alert>
            @endif
            {{ $slot }}
        </main>

        <footer class="px-4 py-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">maorrebos · POS UMKM Desa Wisata Margacinta, Pangandaran</footer>
    </div>

    <x-toast-container />
    <x-confirm-dialog />
    @livewireScripts
</body>
</html>
