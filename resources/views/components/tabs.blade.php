@props(['tabs', 'active' => null])   {{-- tabs: ['kunci' => 'Label'] ; isi: <x-tab-panel name="kunci"> --}}
@php $awal = $active ?? array_key_first($tabs); @endphp
<div x-data="{ tab: @js($awal) }" {{ $attributes }}>
    <div class="flex overflow-x-auto border-b border-slate-200" role="tablist">
        @foreach ($tabs as $kunci => $label)
            <button type="button" role="tab" class="tab" id="tab-{{ $kunci }}"
                    x-bind:class="tab === '{{ $kunci }}' && 'tab-active'" x-bind:aria-selected="tab === '{{ $kunci }}'"
                    aria-controls="panel-{{ $kunci }}" x-on:click="tab = '{{ $kunci }}'">{{ $label }}</button>
        @endforeach
    </div>
    <div class="pt-6">{{ $slot }}</div>
</div>
