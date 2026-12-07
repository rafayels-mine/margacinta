@props(['light' => false, 'stacked' => false])
{{-- Logo Desa Wisata Margacinta: bukit berundak, atap rumah, dan matahari. `light` untuk latar gelap. --}}
@php $teks = $light ? 'text-white' : 'text-brand-800'; @endphp
<span {{ $attributes->class(['inline-flex items-center gap-3', 'flex-col text-center' => $stacked]) }}>
    <svg viewBox="0 0 96 64" class="{{ $stacked ? 'h-14 w-[5.25rem]' : 'h-10 w-[3.75rem]' }} shrink-0" role="img" aria-label="Logo Desa Wisata Margacinta">
        <defs>
            <linearGradient id="lg-bukit" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7fc17a" /><stop offset="1" stop-color="#2f7144" /></linearGradient>
        </defs>
        <path d="M2 54 28 16c3-4 8-4 11 0l10 14 8-10c3-4 8-4 11 0l24 34z" fill="url(#lg-bukit)" />
        <path d="M2 58c20-9 52-9 92 0v4H2z" fill="#f6c343" />
        <path d="M2 58c28-6 60-6 92-2" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="2" />
        <path d="M44 42l8-6 8 6v8H44z" fill="#fff" fill-opacity=".92" /><path d="M42 43l10-8 10 8" fill="none" stroke="#8a5a2b" stroke-width="2.5" stroke-linecap="round" />
        <circle cx="76" cy="18" r="6" fill="#f6c343" />
    </svg>
    <span class="{{ $teks }} {{ $stacked ? 'text-xl' : 'text-lg' }} font-bold leading-tight">Desa Wisata<br>Margacinta</span>
</span>
