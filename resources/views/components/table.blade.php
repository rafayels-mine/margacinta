@props([
    'headers' => [],            // ['Nama', '>Harga'] — awalan ">" = rata kanan (angka)
    'empty' => false,
    'emptyTitle' => 'Belum ada data',
    'emptyText' => null,
    'emptyIcon' => 'inbox',
])
<div>
    <div class="table-wrap" tabindex="0" role="region" aria-label="{{ $attributes->get('aria-label', 'Tabel data') }}">
        <table {{ $attributes->except('aria-label')->class(['table']) }}>
            @if ($headers)
                <thead>
                    <tr>
                        @foreach ($headers as $h)
                            @php $kanan = str_starts_with($h, '>'); @endphp
                            <th scope="col" @class(['num' => $kanan])>{{ $kanan ? substr($h, 1) : $h }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            @if (! $empty)<tbody>{{ $slot }}</tbody>@endif
        </table>
        @if ($empty)
            <x-empty-state :title="$emptyTitle" :text="$emptyText" :icon="$emptyIcon">{{ $emptyAction ?? '' }}</x-empty-state>
        @endif
    </div>
    <p class="mt-2 text-xs text-slate-400 sm:hidden">Geser ke samping untuk melihat kolom lain.</p>
</div>
