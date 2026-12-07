@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between gap-3" role="navigation" aria-label="Navigasi halaman">
        <p class="hidden text-sm text-slate-500 sm:block">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary pointer-events-none opacity-50" aria-disabled="true"><x-icon name="chevron-left" />Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary"><x-icon name="chevron-left" />Sebelumnya</a>
            @endif
            <span class="text-sm font-medium text-slate-600">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary">Berikutnya<x-icon name="chevron-right" /></a>
            @else
                <span class="btn btn-secondary pointer-events-none opacity-50" aria-disabled="true">Berikutnya<x-icon name="chevron-right" /></span>
            @endif
        </div>
    </nav>
@endif
