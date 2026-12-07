@props(['name', 'price' => null, 'image' => null, 'badge' => null, 'badgeTone' => 'info', 'compact' => false, 'stock' => null])
@use('App\Support\Format')
{{-- Kartu produk bergambar (dasar Kasir Visual, NFR-06). Tambahkan x-on:click / href lewat atribut. --}}
<article {{ $attributes->class(['card card-hover group overflow-hidden', 'flex h-full flex-col' => $compact]) }}>
    <div class="relative {{ $compact ? 'h-20 bg-slate-100' : 'aspect-[4/3] bg-brand-50' }}" x-data="{ rusak: false }">
        @if ($image)
            {{-- Bila berkas gambar hilang, tampilkan ikon cadangan alih-alih ikon gambar rusak. --}}
            <img src="{{ $image }}" alt="{{ $name }}" loading="lazy" x-show="! rusak" x-on:error="rusak = true" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
            <div x-show="rusak" x-cloak class="grid h-full w-full place-items-center text-brand-300" role="img" aria-label="Gambar {{ $name }} tidak dapat dimuat"><x-icon name="image" :class="$compact ? 'h-8 w-8' : 'h-12 w-12'" /></div>
        @else
            <div class="grid h-full w-full place-items-center text-brand-300" role="img" aria-label="Gambar {{ $name }} belum tersedia"><x-icon name="image" :class="$compact ? 'h-8 w-8' : 'h-12 w-12'" /></div>
        @endif
        @if ($badge)<x-badge :tone="$badgeTone" class="absolute left-3 top-3 shadow-card">{{ $badge }}</x-badge>@endif
    </div>
    <div class="{{ $compact ? 'flex flex-1 flex-col p-3' : 'p-4' }}">
        <h3 class="line-clamp-2 min-h-[2.75rem] font-semibold leading-snug text-slate-900">{{ $name }}</h3>
        @if ($price)<p class="{{ $compact ? 'mt-auto pt-2 text-base' : 'mt-1 text-lg' }} font-bold tabular-nums text-brand-700">{{ $price }}</p>@endif
        @if ($compact && $stock !== null)<p class="mt-1 text-xs text-slate-500">Sisa stok: {{ Format::angka($stock, 2) }}</p>@endif
        @if (trim($slot))<div class="mt-3">{{ $slot }}</div>@endif
    </div>
</article>
