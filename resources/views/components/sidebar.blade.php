@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $role = $user->role->value;

    // Menu dari config/navigation.php disaring menurut peran. Rute yang belum ada => nonaktif ("Segera").
    $grup = collect(config('navigation'))
        ->filter(fn ($g) => empty($g['debug']) || config('app.debug'))
        ->map(function ($g) use ($role) {
            $g['items'] = collect($g['items'])
                ->filter(fn ($i) => in_array($role, $i['roles']))
                ->map(function ($i) {
                    $i['ada'] = Route::has($i['route']);
                    $i['aktif'] = $i['ada'] && request()->routeIs($i['route'].'*');
                    return $i;
                })->values();
            $g['aktif'] = $g['items']->contains('aktif', true);
            return $g;
        })
        ->filter(fn ($g) => $g['items']->isNotEmpty())
        ->values();
@endphp
<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-[17rem] -translate-x-full flex-col overflow-hidden bg-brand-800 text-white transition-transform duration-200 lg:translate-x-0"
       :class="{ 'translate-x-0 shadow-pop': sidebar }" aria-label="Menu utama">

    {{-- Hiasan dedaunan (dekoratif) --}}
    <svg class="pointer-events-none absolute -bottom-6 left-0 w-full text-brand-300 opacity-[.18]" viewBox="0 0 256 200" fill="currentColor" aria-hidden="true">
        <path d="M-10 200C10 140 30 110 60 90c-6 30-8 60 10 110z" /><path d="M40 200c0-50 20-90 54-120 6 40 0 80-24 120z" />
        <path d="M120 200V120h14v-24h16v24h14v80z" /><path d="M146 84l12-24 12 24z" /><path d="M180 200c4-40 24-70 60-90-4 36-16 66-40 90z" />
    </svg>

    <div class="relative flex shrink-0 flex-col items-center px-4 pb-3 pt-6">
        <a href="{{ route('dashboard') }}" class="rounded-lg" aria-label="DESAMARGA — ke dashboard"><x-logo :light="true" :stacked="true" /></a>
        <button type="button" class="btn btn-icon btn-sm absolute right-3 top-3 text-white hover:bg-white/10 lg:hidden" x-on:click="sidebar = false" aria-label="Tutup menu"><x-icon name="x" /></button>
    </div>

    <nav class="relative flex-1 space-y-1 overflow-y-auto px-3 pb-4 pt-3" aria-label="Navigasi">
        @foreach ($grup as $g)
            @if (! $g['judul'])
                @foreach ($g['items'] as $i)
                    @if ($i['ada'])
                        <a href="{{ route($i['route']) }}" @class(['nav-link', 'nav-link-active' => $i['aktif']]) @if ($i['aktif']) aria-current="page" @endif>
                            <x-icon :name="$i['icon']" class="h-5 w-5 shrink-0" /><span class="truncate">{{ $i['label'] }}</span>
                        </a>
                    @else
                        <span class="nav-link nav-link-disabled" aria-disabled="true" title="Halaman ini tersedia pada tahap berikutnya">
                            <x-icon :name="$i['icon']" class="h-5 w-5 shrink-0" /><span class="truncate">{{ $i['label'] }}</span>
                            <span class="ml-auto rounded-full bg-white/15 px-1.5 py-0.5 text-[0.6rem] font-semibold">Segera</span>
                        </span>
                    @endif
                @endforeach
            @else
                {{-- Kelompok yang dapat dilipat; terbuka otomatis bila berisi halaman aktif --}}
                <div x-data="{ open: @js($g['aktif']) }" class="pt-1">
                    <button type="button" class="nav-link" x-on:click="open = ! open" x-bind:aria-expanded="open">
                        <x-icon :name="$g['icon']" class="h-5 w-5 shrink-0" /><span class="truncate">{{ $g['judul'] }}</span>
                        <x-icon name="chevron-down" class="ml-auto h-4 w-4 transition" x-bind:class="open && 'rotate-180'" />
                    </button>
                    <ul x-show="open" x-cloak class="ml-[1.35rem] mt-1 space-y-0.5 border-l border-white/20 pl-3">
                        @foreach ($g['items'] as $i)
                            <li>
                                @if ($i['ada'])
                                    <a href="{{ route($i['route']) }}" @class(['nav-sub', 'nav-sub-active' => $i['aktif']]) @if ($i['aktif']) aria-current="page" @endif>{{ $i['label'] }}</a>
                                @else
                                    <span class="nav-sub nav-sub-disabled" aria-disabled="true">{{ $i['label'] }}<span class="ml-auto rounded-full bg-white/15 px-2 py-0.5 text-[0.6rem] font-semibold">Segera</span></span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Kartu pengguna --}}
    <div class="relative shrink-0 p-3" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
        <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="menu-panel bottom-full left-3 right-3 mb-1 mt-0">
            @include('components.partials.logout-form', ['kelas' => 'menu-item'])
        </div>
        <button type="button" class="flex w-full items-center gap-3 rounded-2xl bg-white/10 px-3 py-2.5 text-left hover:bg-white/15" x-on:click="open = ! open" aria-haspopup="true" x-bind:aria-expanded="open">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/90 font-bold text-brand-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                <span class="block truncate text-xs text-white/75">{{ $user->role->label() }}</span>
            </span>
            <x-icon name="chevron-down" class="h-4 w-4 shrink-0" />
        </button>
    </div>
</aside>

{{-- Latar gelap saat menu terbuka di layar kecil --}}
<div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" x-on:click="sidebar = false"></div>
