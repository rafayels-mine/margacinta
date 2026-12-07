@props(['values' => [], 'color' => '#2f7144'])
@php
    // Garis tren mini (dekoratif; angka utamanya sudah tertulis di kartu).
    $vals = array_values(array_map('floatval', $values)) ?: [0, 0];
    if (count($vals) < 2) { $vals[] = $vals[0]; }
    $w = 120; $h = 44; $pad = 4;
    $min = min($vals); $max = max($vals); $r = ($max - $min) ?: 1;
    $n = count($vals);
    $titik = [];
    foreach ($vals as $i => $v) {
        $titik[] = [$pad + ($w - 2 * $pad) * $i / ($n - 1), $pad + ($h - 2 * $pad) * (1 - ($v - $min) / $r)];
    }
    $d = \App\Support\SvgPath::halus($titik, $pad, $h - $pad);
    $area = \App\Support\SvgPath::area($d, $titik[0][0], $titik[$n - 1][0], $h);
    $gid = 'sp'.substr(md5($d.$color), 0, 8);
@endphp
<svg viewBox="0 0 {{ $w }} {{ $h }}" {{ $attributes }} aria-hidden="true" preserveAspectRatio="none">
    <defs><linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="{{ $color }}" stop-opacity=".28" /><stop offset="100%" stop-color="{{ $color }}" stop-opacity="0" /></linearGradient></defs>
    <path d="{{ $area }}" fill="url(#{{ $gid }})" />
    <path d="{{ $d }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke" />
</svg>
