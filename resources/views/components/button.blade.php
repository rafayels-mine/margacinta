@props([
    'variant' => 'primary',   // primary | secondary | danger | accent | ghost
    'size' => 'md',           // sm | md | lg
    'icon' => null,
    'href' => null,
    'type' => 'button',
    'loading' => false,       // true => tombol terkunci + spinner saat form dikirim
])
@php
    $kelas = 'btn btn-'.$variant.match ($size) { 'sm' => ' btn-sm', 'lg' => ' btn-lg', default => '' };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>
        @if ($icon)<x-icon :name="$icon" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }} @if ($loading) data-loading-btn @endif>
        @if ($loading)<x-icon name="loader" class="hidden h-5 w-5 animate-spin" data-spinner />@endif
        @if ($icon)<x-icon :name="$icon" />@endif
        {{ $slot }}
    </button>
@endif
