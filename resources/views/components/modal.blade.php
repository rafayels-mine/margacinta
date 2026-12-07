@props(['name', 'title', 'maxWidth' => 'lg', 'wire' => null])
@php
    $lebar = ['md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-2xl', '2xl' => 'sm:max-w-4xl'][$maxWidth] ?? 'sm:max-w-lg';
    // Mode Livewire: <x-modal wire="showForm"> — buka/tutup dikendalikan properti komponen.
    // Mode Alpine  : <x-modal name="x"> — $dispatch('open-modal', 'x') / $dispatch('close-modal', 'x').
    $awal = $wire ? "\$wire.entangle('$wire').live" : 'false';
@endphp
<div x-data="{ open: {{ $awal }} }"
     @if (! $wire)
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     @endif
     x-effect="if (open) $nextTick(() => $refs.panel?.querySelector('input:not([type=hidden]):not([disabled]),select,textarea')?.focus())"
     x-on:keydown.escape.window="open = false"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
     role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-judul">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-slate-900/50" x-on:click="open = false"></div>

    <div x-ref="panel" x-show="open"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
         class="relative flex max-h-[92vh] w-full flex-col rounded-t-2xl bg-white shadow-pop sm:rounded-2xl {{ $lebar }}">
        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 id="modal-{{ $name }}-judul">{{ $title }}</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" x-on:click="open = false" aria-label="Tutup"><x-icon name="x" /></button>
        </header>
        <div class="overflow-y-auto px-5 py-5">{{ $slot }}</div>
        @isset($footer)
            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:justify-end">{{ $footer }}</footer>
        @endisset
    </div>
</div>
