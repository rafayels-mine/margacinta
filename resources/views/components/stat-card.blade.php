@props([
    'label', 'value', 'icon' => 'chart',
    'tone' => 'brand',          // brand | orange | violet | danger
    'trend' => null,            // persen perubahan vs periode lalu (null = tidak ada pembanding)
    'trendLabel' => 'dari bulan lalu',
    'spark' => null,            // deret angka untuk garis tren mini
    'note' => null,
    'invert' => false,          // true: kenaikan = kabar buruk (mis. pengeluaran)
])
@php
    $gaya = [
        'brand' => ['bg-brand-100 text-brand-700', '#3f8a55', 'from-brand-50/80'],
        'orange' => ['bg-orange-100 text-orange-600', '#f59e0b', 'from-orange-50/80'],
        'violet' => ['bg-violet-100 text-violet-600', '#a855f7', 'from-violet-50/80'],
        'danger' => ['bg-red-100 text-red-600', '#dc2626', 'from-red-50/80'],
    ][$tone] ?? ['bg-brand-100 text-brand-700', '#3f8a55', 'from-brand-50/80'];

    $naik = $trend !== null && $trend >= 0;
    $baik = $trend === null ? null : ($invert ? ! $naik : $naik);
@endphp
<div {{ $attributes->class(['card flex items-start gap-4 p-4 sm:p-5']) }}>
    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full {{ $gaya[0] }}"><x-icon :name="$icon" class="h-7 w-7" /></span>
    <div class="min-w-0 flex-1">
        <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
        <p class="break-words text-xl font-bold tabular-nums text-slate-900 sm:text-2xl">{{ $value }}</p>
        @if ($trend !== null)
            <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs">
                <span class="inline-flex items-center gap-0.5 font-bold {{ $baik ? 'text-emerald-600' : 'text-red-600' }}">
                    <x-icon :name="$naik ? 'arrow-up' : 'arrow-down'" class="h-3.5 w-3.5" />{{ ($naik ? '+' : '').rtrim(rtrim(number_format($trend, 1, ',', '.'), '0'), ',') }}%
                </span>
                <span class="text-slate-500">{{ $trendLabel }}</span>
            </p>
        @elseif ($note)
            <p class="mt-0.5 text-xs text-slate-500">{{ $note }}</p>
        @endif
        @if ($spark)<x-sparkline :values="$spark" :color="$gaya[1]" class="mt-2 h-8 w-full" />@endif
    </div>
</div>
