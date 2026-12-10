@props(['light' => false, 'stacked' => false, 'tagline' => true])
{{-- Logo maorrebos: lingkaran hijau hutan berisi gunung, matahari, dan sungai berkelok. `light` untuk latar gelap. --}}
@php
    $nama = $light ? 'text-white' : 'text-brand-800';
    $sub = $light ? 'text-[#7FD1AE]' : 'text-[#3E9A7A]';
    $uid = 'lg'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-3', 'flex-col text-center' => $stacked]) }}>
    <svg viewBox="0 0 64 64" class="{{ $stacked ? 'h-16 w-16' : 'h-12 w-12' }} shrink-0" role="img" aria-label="Logo maorrebos">
        <defs><clipPath id="{{ $uid }}"><circle cx="32" cy="32" r="32" /></clipPath></defs>
        <circle cx="32" cy="32" r="32" fill="#1F5A3A" />
        <g clip-path="url(#{{ $uid }})">
            <circle cx="32" cy="21" r="8.5" fill="#F5B335" />
            <path d="M3 54C13 38 21 25 32 25s19 13 29 29z" fill="#4E9466" />
            <path d="M0 64V47c10-8 20-6 30 2l3 15z" fill="#A6D6A9" />
            <path d="M31 64l4-14c9-9 19-10 29-4v18z" fill="#8CC79A" />
            <path d="M24 64c2-8 12-10 9-16-2-4-4-6-1-10 3 4 6 6 7 10 3 7-5 9-3 16z" fill="#7FD1AE" />
        </g>
        @if ($light)<circle cx="32" cy="32" r="31" fill="none" stroke="#F6F2E9" stroke-opacity=".55" stroke-width="2" />@endif
    </svg>
    <span class="flex flex-col leading-none {{ $stacked ? 'items-center' : '' }}">
        <span class="{{ $nama }} {{ $stacked ? 'text-3xl' : 'text-2xl' }} font-extrabold lowercase tracking-tight">maorrebos</span>
        @if ($tagline)<span class="{{ $sub }} mt-1 text-xs font-medium">POS UMKM · Desa Margacinta</span>@endif
    </span>
</span>
