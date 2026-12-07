{{-- Notifikasi toast global. Flash session (success/error/warning/info/status) ditampilkan otomatis. --}}
@php
    $flash = collect(['success', 'error', 'warning', 'info'])
        ->mapWithKeys(fn ($t) => [$t => session($t)])
        ->when(session('status'), fn ($c) => $c->put('success', session('status')))
        ->filter()->map(fn ($m, $t) => ['type' => $t, 'message' => $m])->values();
@endphp
<div x-data x-init='@json($flash).forEach(f => $store.toast.push(f.type, f.message, f.type === "error" ? 8000 : 5000))'
     class="pointer-events-none fixed inset-x-0 top-0 z-[70] flex flex-col items-center gap-2 p-4 sm:items-end"
     aria-live="polite" aria-atomic="false">
    <template x-for="t in $store.toast.items" :key="t.id">
        <div x-transition.opacity.duration.200ms role="status"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-pop"
             :class="{ 'border-emerald-200': t.type === 'success', 'border-red-200': t.type === 'error', 'border-amber-200': t.type === 'warning', 'border-sky-200': t.type === 'info' }">
            <span class="mt-0.5 shrink-0" :class="{ 'text-emerald-600': t.type === 'success', 'text-red-600': t.type === 'error', 'text-amber-600': t.type === 'warning', 'text-sky-600': t.type === 'info' }">
                <x-icon name="check-circle" class="h-5 w-5" x-show="t.type === 'success'" />
                <x-icon name="x-circle" class="h-5 w-5" x-show="t.type === 'error'" />
                <x-icon name="alert" class="h-5 w-5" x-show="t.type === 'warning'" />
                <x-icon name="info" class="h-5 w-5" x-show="t.type === 'info'" />
            </span>
            <p class="min-w-0 flex-1 text-sm font-medium text-slate-800" x-text="t.message"></p>
            <button type="button" class="-m-1 rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" x-on:click="$store.toast.remove(t.id)" aria-label="Tutup notifikasi">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>
