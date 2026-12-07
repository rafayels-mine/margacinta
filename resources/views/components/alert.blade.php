@props(['type' => 'info', 'title' => null])   {{-- success | danger | warning | info --}}
@php
    $gaya = [
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-900', 'check-circle', 'text-emerald-600'],
        'danger' => ['border-red-200 bg-red-50 text-red-900', 'x-circle', 'text-red-600'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-900', 'alert', 'text-amber-600'],
        'info' => ['border-sky-200 bg-sky-50 text-sky-900', 'info', 'text-sky-600'],
    ][$type] ?? ['border-sky-200 bg-sky-50 text-sky-900', 'info', 'text-sky-600'];
@endphp
<div role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}" {{ $attributes->class(['flex gap-3 rounded-xl border p-4', $gaya[0]]) }}>
    <x-icon :name="$gaya[1]" class="mt-0.5 h-5 w-5 shrink-0 {{ $gaya[2] }}" />
    <div class="min-w-0 text-sm">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div @class(['mt-0.5' => $title])>{{ $slot }}</div>
    </div>
</div>
