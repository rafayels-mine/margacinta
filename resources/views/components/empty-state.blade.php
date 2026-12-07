@props(['title' => 'Belum ada data', 'text' => null, 'icon' => 'inbox'])
<div {{ $attributes->class(['flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-icon :name="$icon" class="h-7 w-7" /></span>
    <p class="mt-4 text-base font-semibold text-slate-800">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>@endif
    @if (trim($slot))<div class="mt-5">{{ $slot }}</div>@endif
</div>
