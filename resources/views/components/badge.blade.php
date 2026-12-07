@props(['tone' => 'neutral'])   {{-- success | warning | danger | info | neutral --}}
<span {{ $attributes->class(['badge', 'badge-'.$tone]) }}>{{ $slot }}</span>
