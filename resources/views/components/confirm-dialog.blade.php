{{-- Dialog konfirmasi global (satu instance di layout). Pakai:
     - Form : <form data-confirm="Hapus bahan ini?" data-confirm-title="Hapus data">
     - JS   : if (await Alpine.store('dialog').confirm({title, message, tone: 'danger'|'primary'})) {...} --}}
<div x-data x-show="$store.dialog.open" x-cloak
     x-on:keydown.escape.window="$store.dialog.open && $store.dialog.answer(false)"
     class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center"
     role="alertdialog" aria-modal="true" aria-labelledby="dialog-judul" aria-describedby="dialog-pesan">
    <div x-show="$store.dialog.open" x-transition.opacity class="absolute inset-0 bg-slate-900/50" x-on:click="$store.dialog.answer(false)"></div>
    <div x-show="$store.dialog.open" x-transition
         class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-pop">
        <div class="flex items-start gap-4">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full"
                  :class="$store.dialog.tone === 'danger' ? 'bg-red-100 text-red-600' : 'bg-brand-100 text-brand-700'">
                <x-icon name="alert" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <h2 id="dialog-judul" x-text="$store.dialog.title"></h2>
                <p id="dialog-pesan" class="mt-1 text-slate-600" x-text="$store.dialog.message"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-secondary" x-on:click="$store.dialog.answer(false)" x-text="$store.dialog.cancelText"></button>
            <button type="button" class="btn" :class="$store.dialog.tone === 'danger' ? 'btn-danger' : 'btn-primary'"
                    x-on:click="$store.dialog.answer(true)" x-text="$store.dialog.confirmText"></button>
        </div>
    </div>
</div>
