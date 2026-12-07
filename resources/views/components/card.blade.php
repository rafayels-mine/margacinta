@props(['title' => null, 'padding' => true])
<section {{ $attributes->class(['card']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-6">
            @if ($title)<h2>{{ $title }}</h2>@endif
            @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['card-body' => $padding])>{{ $slot }}</div>
    @isset($footer)
        <footer class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/60 px-4 py-3.5 sm:px-6 rounded-b-2xl">{{ $footer }}</footer>
    @endisset
</section>
