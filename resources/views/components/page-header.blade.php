@props(['title', 'subtitle' => null])
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-slate-600">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
