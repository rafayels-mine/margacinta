@props(['name' => 'cari', 'placeholder' => 'Cari...', 'action' => null])
{{-- Kolom pencarian bentuk pil (GET). Nilai terisi dari query string. --}}
<form method="GET" @if ($action) action="{{ $action }}" @endif role="search" {{ $attributes->class(['relative']) }}>
    <label for="cari-{{ $name }}" class="sr-only">{{ $placeholder }}</label>
    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" />
    <input id="cari-{{ $name }}" type="search" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}" autocomplete="off"
           class="input input-pill min-h-[3.25rem]">
</form>
