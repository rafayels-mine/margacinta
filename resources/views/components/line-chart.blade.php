@php $w = \App\View\Components\LineChart::W; @endphp
<figure {{ $attributes->class(['w-full']) }}>
    <div class="mb-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-700" aria-hidden="true">
        @foreach ($garis as $g)
            <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $g['warna'] }}"></span>{{ $g['nama'] }}</span>
        @endforeach
    </div>

    <div class="overflow-x-auto" tabindex="0" aria-label="Grafik dapat digeser ke samping">
    <svg viewBox="0 0 {{ $w }} {{ $tinggiViewBox }}" class="h-auto w-full min-w-[600px]" role="img" aria-labelledby="{{ $id }}-judul" preserveAspectRatio="xMidYMid meet">
        <title id="{{ $id }}-judul">{{ $ringkasan }}</title>
        <defs>
            @foreach ($garis as $i => $g)
                <linearGradient id="{{ $id }}-g{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="{{ $g['warna'] }}" stop-opacity=".22" />
                    <stop offset="100%" stop-color="{{ $g['warna'] }}" stop-opacity="0" />
                </linearGradient>
            @endforeach
        </defs>

        @foreach ($kisi as $k)
            <line x1="52" x2="{{ $w - 16 }}" y1="{{ $k['y'] }}" y2="{{ $k['y'] }}" stroke="{{ $k['nol'] ? '#cbd5e1' : '#e2e8f0' }}" stroke-width="1" @unless ($k['nol']) stroke-dasharray="3 4" @endunless />
            <text x="44" y="{{ $k['y'] + 4 }}" text-anchor="end" font-size="14" fill="#475569">{{ $k['label'] }}</text>
        @endforeach

        @foreach ($garis as $i => $g)
            @if ($g['area'])<path d="{{ $g['area'] }}" fill="url(#{{ $id }}-g{{ $i }})" />@endif
            <path d="{{ $g['d'] }}" fill="none" stroke="{{ $g['warna'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            @foreach ($g['titik'] as $t)
                <circle cx="{{ round($t[0], 2) }}" cy="{{ round($t[1], 2) }}" r="3.5" fill="#fff" stroke="{{ $g['warna'] }}" stroke-width="2" />
            @endforeach
        @endforeach

        @foreach ($labelX as $l)
            <text x="{{ $l['x'] }}" y="{{ $l['y'] }}" text-anchor="middle" font-size="14" fill="#475569">{{ $l['label'] }}</text>
        @endforeach
    </svg>
    </div>
    <p class="mt-1 text-xs text-slate-500 sm:hidden">Geser grafik ke samping untuk melihat selengkapnya.</p>

    {{-- Alternatif teks untuk pembaca layar --}}
    <div class="sr-only"><table>
        <caption>{{ $ringkasan }}</caption>
        <thead><tr><th scope="col">Periode</th>@foreach ($series as $s)<th scope="col">{{ $s['nama'] }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($labels as $i => $label)
                <tr><th scope="row">{{ $label }}</th>@foreach ($series as $s)<td>{{ \App\Support\Format::rupiah($s['nilai'][$i] ?? 0) }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
</figure>
