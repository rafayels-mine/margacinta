@props(['paginator'])
{{-- Paginasi untuk Livewire (WithPagination): tombol, bukan tautan, agar tidak memuat ulang halaman.
     Tata letak membungkus agar tetap rapi di kartu yang sempit. --}}
@if ($paginator->hasPages())
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-x-3 gap-y-2" role="navigation" aria-label="Navigasi halaman">
        <button type="button" wire:click="previousPage" @disabled($paginator->onFirstPage()) class="btn btn-secondary btn-sm" aria-label="Halaman sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /><span class="hidden sm:inline">Sebelumnya</span></button>
        <div class="text-center leading-tight">
            <p class="whitespace-nowrap text-sm font-semibold text-slate-700">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</p>
            <p class="whitespace-nowrap text-xs text-slate-500">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        </div>
        <button type="button" wire:click="nextPage" @disabled(! $paginator->hasMorePages()) class="btn btn-secondary btn-sm" aria-label="Halaman berikutnya"><span class="hidden sm:inline">Berikutnya</span><x-icon name="chevron-right" class="h-4 w-4" /></button>
    </nav>
@endif
